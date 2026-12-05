<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\TYPO3\Backend;

use Doctrine\DBAL\Exception;
use Lex\Entra\Identity\Service\TYPO3\Dto\Synchronization\SynchronizationExtension;
use Lex\Entra\Identity\Configuration\Backend\DirectorySyncSettings;
use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings as BackendExtensionSettings;
use Lex\Entra\Identity\Configuration\Oauth2ClientProviderSettings;
use Lex\Entra\Identity\Domain\Model\EntraIdentity;
use Lex\Entra\Identity\Domain\Repository\Backend\DirectorySyncRunRepository;
use Lex\Entra\Identity\Domain\Repository\Backend\UserRepository;
use Lex\Entra\Identity\Service\MicrosoftEntra\Application\AuthenticationService;
use Lex\Entra\Identity\Service\MicrosoftEntra\Application\ServicePrincipalService;
use Lex\Entra\Identity\Service\MicrosoftEntra\Application\UserService;
use Lex\Entra\Identity\Service\TYPO3\Dto\MicrosoftEntra\DirectoryUser;
use Lex\Entra\Identity\Service\TYPO3\Dto\Synchronization\SyncOptions;
use Lex\Entra\Identity\Service\TYPO3\Dto\Synchronization\SyncResult;
use Lex\Entra\Identity\Service\TYPO3\UserProfileImageSyncService;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Throwable;
use TYPO3\CMS\Core\Crypto\PasswordHashing\PasswordHashFactory;
use TYPO3\CMS\Core\Locking\Exception\LockAcquireWouldBlockException;
use TYPO3\CMS\Core\Locking\LockFactory;
use TYPO3\CMS\Core\Locking\LockingStrategyInterface;

class ApplicationUserSynchronizationService implements LoggerAwareInterface
{
    use LoggerAwareTrait;

    protected const string LOCK_ID = 'lex_entra_identity_directory_user_sync';
    private const string DISABLED_NOT_ASSIGNED = 'not_assigned_to_application';
    private const string DISABLED_IN_ENTRA = 'entra_account_disabled';
    private const string DISABLED_UNLINKED_NOT_IN_ENTRA = 'unlinked_not_in_entra';
    private const string DISABLED_NO_VALID_APP_ROLE = 'no_valid_app_role';

    protected DirectorySyncSettings $directorySyncSettings;

    public function __construct(
        readonly BackendExtensionSettings                   $extensionSettings,
        protected readonly LockFactory                      $lockFactory,
        #[Autowire(expression: 'service("oauth2_client_provider_settings")')]
        protected readonly Oauth2ClientProviderSettings     $oauth2ClientProviderSettings,
        protected readonly AuthenticationService            $authenticationService,
        protected readonly ServicePrincipalService          $servicePrincipalService,
        protected readonly UserService                      $userService,
        protected readonly UserProfileImageSyncService      $userProfileImageSyncService,
        protected readonly AppRoleAccessService             $appRoleAccessService,
        protected readonly AppRolesSynchronizationService   $appRolesSynchronizationService,
        protected readonly UserRepository                   $userRepository,
        protected readonly DirectorySyncRunRepository       $runRepository,
        protected readonly PasswordHashFactory              $passwordHashFactory,
        protected readonly DirectorySyncNotificationService $notificationService,
        protected readonly SynchronizationExtension          $accessGovernance,
    ) {
        $this->directorySyncSettings = $extensionSettings->getDirectorySyncSettings();
    }

    public function synchronize(SyncOptions $options): SyncResult
    {
        $result = new SyncResult(dryRun: !$options->applyChanges);

        if(!$this->extensionSettings->isEnabled()) {
            $result->errors[] = 'LEX Identity & Access is disabled for the Backend. No directory synchronization will be performed.';
            return $this->finish($result, $options);
        }

        if (!$this->directorySyncSettings->isSyncEnabled()) {
            $result->errors[] = 'Directory synchronization is disabled in extension configuration.';
            return $this->finish($result, $options);
        }

        $capabilities = LockingStrategyInterface::LOCK_CAPABILITY_EXCLUSIVE | LockingStrategyInterface::LOCK_CAPABILITY_NOBLOCK;
        try {
            $locker = $this->lockFactory->createLocker(self::LOCK_ID, $capabilities);
            $lockAcquired = $locker->acquire($capabilities);
            if (!$lockAcquired) {
                $result->errors[] = 'Another Microsoft Entra directory synchronization is already running.';
                return $this->finish($result, $options);
            }
        } catch (LockAcquireWouldBlockException) {
            $result->errors[] = 'Another Microsoft Entra directory synchronization is already running.';
            return $this->finish($result, $options);
        } catch (Throwable $exception) {
            $this->logger->error('Unable to acquire the Microsoft Entra directory synchronization lock.', ['exception' => $exception]);
            $result->errors[] = 'Unable to acquire the synchronization lock: ' . $exception->getMessage();
            return $this->finish($result, $options);
        }

        $graphFailed = false;
        $snapshotComplete = false;
        try {
            $remoteUsers = $this->fetchUsersAssignedToApplication();
            $snapshotComplete = true;

            $result->remoteUsers = count($remoteUsers);
            $managedUsers = $this->userRepository->findAllManagedExcludingDeleted();
            $result->managedLocalUsers = count($managedUsers);

            if ($remoteUsers === [] && !$this->directorySyncSettings->allowEmptyAssignmentSet()) {
                $result->errors[] = 'Microsoft Graph returned no assigned user. No local account was modified or disabled.';
                $this->recordGraphUnavailable($options, $result);
                return $this->finish($result, $options);
            }

            foreach ($remoteUsers as $remoteUser) {
                try {
                    $this->synchronizeOne($remoteUser, $options, $result);
                } catch (Throwable $exception) {
                    $this->logger->error('Unable to synchronize one Microsoft Entra user.', [
                        'entraUserId' => $remoteUser->id,
                        'userPrincipalName' => $remoteUser->userPrincipalName,
                        'exception' => $exception,
                    ]);
                    $result->skipped++;
                    $result->skippedUsers[] = $remoteUser->userPrincipalName . ' [' . $remoteUser->id . '] - synchronization error';
                    $result->errors[] = 'Unable to synchronize ' . $remoteUser->userPrincipalName . ': ' . $exception->getMessage();
                }
            }

            // Never run destructive phases after a partial user synchronization failure.
            if ($result->errors === []) {
                $this->processMissingManagedUsers($remoteUsers, $managedUsers, $options, $result);
                $this->processUnlinkedUsers($remoteUsers, $options, $result);
                $this->enforceAccessGovernance($remoteUsers, $managedUsers, $options, $result);
            } else {
                $result->disableStageBlocked = true;
                $result->warnings[] = 'The disable phases were skipped because at least one user could not be synchronized.';
            }

        } catch (Throwable $exception) {
            $graphFailed = !$snapshotComplete;
            $this->logger->error('Microsoft Entra directory synchronization failed.', ['exception' => $exception]);
            $result->errors[] = $exception->getMessage();
        } finally {
            try {
                $locker->release();
            } catch (Throwable $exception) {
                $this->logger->warning('Unable to release the Microsoft Entra directory synchronization lock.', ['exception' => $exception]);
            }
        }

        if ($graphFailed) {
            $this->recordGraphUnavailable($options, $result);
        }

        return $this->finish($result, $options);
    }

    /**
     * Governance access is enforced when:
     * 1. Apply changes is enabled.
     * 2. Session governance is enabled in the extension settings OR is explicitly enforced.
     *
     * @param array<string, DirectoryUser> $remoteUsers
     * @param list<array<string, mixed>> $managedUsers
     */
    private function enforceAccessGovernance(array $remoteUsers, array $managedUsers, SyncOptions $options, SyncResult $result): void
    {
        if (!$options->applyChanges) {
            return;
        }

        // reconciliationInterval is applied by the scheduler command before Graph is called.
        // A complete snapshot must not be discarded after it has already been retrieved.
        $this->accessGovernance->afterCompleteSnapshot($remoteUsers, $managedUsers, $options, $result);
    }

    private function recordGraphUnavailable(SyncOptions $options, SyncResult $result): void
    {
        if (!$options->applyChanges) {
            return;
        }

        $this->accessGovernance->afterUnavailableSnapshot($options, $result);
    }

    protected function synchronizeOne(DirectoryUser $remoteUser, SyncOptions $options, SyncResult $result): void
    {
        if (EntraIdentity::tryFrom($remoteUser->tenantId, $remoteUser->id) === null) {
            $result->skipped++;
            $result->skippedUsers[] = $remoteUser->userPrincipalName . ' [' . $remoteUser->id . '] - invalid tenant or object id';
            $result->warnings[] = 'Refused to synchronize ' . $remoteUser->userPrincipalName . ' because the tenant id or object id is not a UUID.';
            return;
        }

        $record = $this->userRepository->findByEntraIdentifierExcludingDeleted($remoteUser->tenantId, $remoteUser->id);

        if ($record === null) {
            // The goal here: Prevent identity collisions - protect identity uniqueness (tenant+object)
            // When no local account exists for this Microsoft Entra identity, but at least one local account exists with the
            // username/email of the remote user, it's a big problem. Let's refuse to synchronize this user and report it.
            $matches = $this->userRepository->findAllByUsernameOrEmailExcludingDeleted($remoteUser->userPrincipalName, $remoteUser->email);
            if ($matches !== []) {
                $this->reportLocalAccountMatchRefused($remoteUser, $matches, $result);
                return;
            }
        }

        if ($record === null || !$this->isLocalUserProtected($record)) {
            // When the remote user has not a local account yet, OR if it has one, when it is not a protected account,
            // his role must grant him access, otherwise the synchronization will be refused to create his local account
            // and report it.
            $decision = $this->appRoleAccessService->evaluate($remoteUser->roles);
            if (!$decision->granted) {
                $this->reportAppRoleAccessRefused($remoteUser, $decision, $result);
                if ($record !== null) {
                    $result->confirmedUnauthorizedUsers[] = $record;
                }
                return;
            }
        }

        if ($record === null) {
            // This remote user cannot be found in the local database. It will be created later is the settings allow it.
            if (!$remoteUser->accountEnabled) {
                $result->skipped++;
                $result->skippedUsers[] = $remoteUser->userPrincipalName . ' - Entra account disabled';
                return;
            }
            if (!$this->directorySyncSettings->canCreateMissingUsers()) {
                $result->skipped++;
                $result->skippedUsers[] = $remoteUser->userPrincipalName . ' - creation disabled';
                return;
            }

            // At this point, all conditions are met to create the local account of this remote user.

            $record = $this->createBasicUserRecord($remoteUser);
            $this->applyRemoteData($remoteUser, $record, true);
            if ($options->applyChanges) {
                $uid = $this->userRepository->createUser($record);
                $record['uid'] = $uid;
                $this->userRepository->linkIdentity($uid, $remoteUser->tenantId, $remoteUser->id);
                $record[UserRepository::IDENTITY_TENANT_ID] = strtolower($remoteUser->tenantId);
                $record[UserRepository::IDENTITY_OBJECT_ID] = strtolower($remoteUser->id);
                $this->syncProfileImage($remoteUser, $record, $result);
            }
            $result->created++;
            $result->createdUsers[] = $remoteUser->userPrincipalName;
            return;
        }

        // A local account exists for the remote user. Update it if settings allow it.

        if (!$this->directorySyncSettings->canUpdateUsers()) {
            $result->skipped++;
            $result->skippedUsers[] = $remoteUser->userPrincipalName . ' - update disabled';
            return;
        }

        $wasDisabledByIntegration = in_array(
            (string)($record[UserRepository::DISABLED_REASON_COLUMN_NAME] ?? ''),
            [self::DISABLED_NOT_ASSIGNED, self::DISABLED_IN_ENTRA, self::DISABLED_UNLINKED_NOT_IN_ENTRA, self::DISABLED_NO_VALID_APP_ROLE],
            true
        );
        $this->applyRemoteData($remoteUser, $record, false);

        if ($remoteUser->accountEnabled) {
            if ($wasDisabledByIntegration && $this->directorySyncSettings->canReactivateManagedUsers()) {
                $record['disable'] = 0;
                $record[UserRepository::DISABLED_REASON_COLUMN_NAME] = '';
                $result->reactivated++;
            }
        } elseif ($this->isLocalUserProtected($record)) {
            // A break-glass account must stay usable when Entra is the problem. Report, never disable.
            $uid = (int)($record['uid'] ?? 0);
            $result->warnings[] = sprintf(
                'Protected local account %s [uid=%d] is linked to a disabled Microsoft Entra account (%s). It was not disabled. You should normalize the situation to suppress this warning.',
                (string)($record['username'] ?? ('uid=' . $uid)),
                $uid,
                $remoteUser->userPrincipalName
            );
            $this->logger?->warning('Refused to disable a protected backend account linked to a disabled Microsoft Entra account. 
            To suppress this warning, either remove this local user from the protected account or enable it in Microsoft Entra (if you did it by mistake).', [
                'localUid' => $uid,
                'entraUserId' => $remoteUser->id,
                'userPrincipalName' => $remoteUser->userPrincipalName,
            ]);
        } else {
            $wasAlreadyDisabledForEntra = (int)($record['disable'] ?? 0) === 1
                && (string)($record[UserRepository::DISABLED_REASON_COLUMN_NAME] ?? '') === self::DISABLED_IN_ENTRA;
            $record['disable'] = 1;
            $record[UserRepository::DISABLED_REASON_COLUMN_NAME] = self::DISABLED_IN_ENTRA;
            if (!$wasAlreadyDisabledForEntra) {
                $result->disabled++;
                $result->disabledUsers[] = $remoteUser->userPrincipalName . ' - Microsoft Entra account disabled';
            }
        }

        if ($options->applyChanges) {
            $this->userRepository->updateUser($record);
            $this->syncProfileImage($remoteUser, $record, $result);
        }
        $result->updated++;
    }

    public function createBasicUserRecord(DirectoryUser $remoteUser): array
    {
        $saltingInstance = $this->passwordHashFactory->getDefaultHashInstance('BE');

        $username = $remoteUser->userPrincipalName ?: 'entra_' . substr(str_replace('-', '', $remoteUser->id), 0, 20);

        $now = time();

        return [
            'pid' => 0,
            'username' => $username,
            'email' => $remoteUser->email,
            'crdate' => $now,
            'tstamp' => $now,
            'admin' => 0,
            'disable' => 0,
            'starttime' => 0,
            'endtime' => 0,
            'password' => $saltingInstance->getHashedPassword(bin2hex(random_bytes(32))),
            'realName' => $remoteUser->displayName,
            'usergroup' => '',
            'lang' => $this->directorySyncSettings->getDefaultUserLanguage(),
            'options' => 3, // Mount from groups
            UserRepository::LINKED_AT_COLUMN_NAME => $now,
            UserRepository::LAST_SYNC_AT_COLUMN_NAME => $now,
            UserRepository::LAST_SYNC_OK_COLUMN_NAME => 1,
            UserRepository::LAST_SYNC_MESSAGE_COLUMN_NAME => '',
            UserRepository::LAST_SEEN_AT_COLUMN_NAME => $now,
            UserRepository::DISABLED_REASON_COLUMN_NAME => '',
        ];
    }

    /**
     * @param array<string,mixed> $record
     * @throws Exception
     * @throws RuntimeException When the local account is already linked to a different Entra identity.
     */
    protected function applyRemoteData(DirectoryUser $remoteUser, array &$record, bool $isNew): void
    {
        $current = EntraIdentity::tryFrom(
            (string)($record[UserRepository::IDENTITY_TENANT_ID] ?? ''),
            (string)($record[UserRepository::IDENTITY_OBJECT_ID] ?? '')
        );
        $remote = EntraIdentity::tryFrom($remoteUser->tenantId, $remoteUser->id);
        if ($remote === null) {
            throw new RuntimeException('Remote Entra identity is not a valid tenant id and object id.', 1772611001);
        }
        if ($current !== null && !$current->isSame($remote)) {
            throw new RuntimeException(
                sprintf(
                    'Refused to replace Entra identifier %s/%s with %s/%s on local account uid=%d.',
                    $current->tenantId,
                    $current->objectId,
                    $remote->tenantId,
                    $remote->objectId,
                    (int)($record['uid'] ?? 0)
                ),
                1772611001
            );
        }

        $now = time();

        $record[UserRepository::LINKED_AT_COLUMN_NAME] = (int)($record[UserRepository::LINKED_AT_COLUMN_NAME] ?? 0) ?: $now;
        $record[UserRepository::LAST_SEEN_AT_COLUMN_NAME] = $now;
        $record[UserRepository::LAST_SYNC_AT_COLUMN_NAME] = $now;
        $record[UserRepository::LAST_SYNC_OK_COLUMN_NAME] = 1;
        $record[UserRepository::LAST_SYNC_MESSAGE_COLUMN_NAME] = '';
        $record[UserRepository::LAST_ROLES_COLUMN_NAME] = implode(',', $remoteUser->roles);
        $record['realName'] = $remoteUser->displayName;
        $record['email'] = $remoteUser->email;
        $record['tstamp'] = $now;

        $this->appRolesSynchronizationService->sync($remoteUser, $record);

        if ($isNew && !$remoteUser->accountEnabled) {
            $record['disable'] = 1;
            $record[UserRepository::DISABLED_REASON_COLUMN_NAME] = self::DISABLED_IN_ENTRA;
        }
    }

    /**
     * Persist the Entra profile photo onto an already stored local account.
     *
     * @param array<string,mixed> $record
     */
    protected function syncProfileImage(DirectoryUser $remoteUser, array &$record, SyncResult $result): void
    {
        try {
            $newImageContent = $this->userService->fetchProfilePhoto($remoteUser->accessToken, $remoteUser->id);
            $this->userProfileImageSyncService->sync($newImageContent, $record, UserRepository::TABLE_NAME, UserRepository::AVATAR_COLUMN_NAME);
        } catch (Throwable $exception) {
            if ($exception->getCode() === 404) {
                $this->userProfileImageSyncService->sync(null, $record, UserRepository::TABLE_NAME, UserRepository::AVATAR_COLUMN_NAME);
            } else {
                $result->warnings[] = 'Unable to fetch profile photo for ' . $remoteUser->userPrincipalName . ': ' . $exception->getMessage();
            }
        }
    }

    /**
     * @param array<string, DirectoryUser> $remoteUsers
     * @param array<int, array<string,mixed>> $managedUsers
     */
    protected function processMissingManagedUsers(array $remoteUsers, array $managedUsers, SyncOptions $options, SyncResult $result): void
    {
        $configuredTenant = strtolower(trim($this->oauth2ClientProviderSettings->getTenant()));
        $missing = [];
        foreach ($managedUsers as $record) {
            $objectId = strtolower(trim((string)($record[UserRepository::IDENTITY_OBJECT_ID] ?? '')));
            $tenantId = strtolower(trim((string)($record[UserRepository::IDENTITY_TENANT_ID] ?? '')));
            $alreadyDisabledByThisReason = (int)($record['disable'] ?? 0) === 1
                && (string)($record[UserRepository::DISABLED_REASON_COLUMN_NAME] ?? '') === self::DISABLED_NOT_ASSIGNED;
            if ($objectId !== ''
                && $tenantId === $configuredTenant
                && !isset($remoteUsers[$objectId])
                && !$this->isLocalUserProtected($record)
                && !$alreadyDisabledByThisReason) {
                $missing[] = $record;
            }
        }

        $unauthorized = [];
        foreach ($result->confirmedUnauthorizedUsers as $record) {
            $alreadyDisabled = (int)($record['disable'] ?? 0) === 1
                && (string)($record[UserRepository::DISABLED_REASON_COLUMN_NAME] ?? '') === self::DISABLED_NO_VALID_APP_ROLE;
            if (!$this->isLocalUserProtected($record) && !$alreadyDisabled) {
                $unauthorized[] = $record;
            }
        }

        $disableAllowed = $this->directorySyncSettings->canDisableMissingUsers() && $options->allowDisableMissing;
        if (!$disableAllowed) {
            if ($missing !== []) {
                $result->warnings[] = count($missing) . ' managed local account(s) are no longer assigned in Entra; disabling is not enabled.';
            }
            if ($unauthorized !== []) {
                $result->warnings[] = count($unauthorized) . ' managed local account(s) no longer have a valid AppRole; disabling is not enabled.';
            }
            return;
        }

        if ($missing === [] && $unauthorized === []) {
            return;
        }

        /** @var list<array{record: array<string, mixed>, reason: string, message: string}> $actions */
        $actions = [];
        foreach ($missing as $record) {
            $actions[] = [
                'record' => $record,
                'reason' => self::DISABLED_NOT_ASSIGNED,
                'message' => 'Not assigned to the Microsoft Entra enterprise application',
            ];
        }
        foreach ($unauthorized as $record) {
            $actions[] = [
                'record' => $record,
                'reason' => self::DISABLED_NO_VALID_APP_ROLE,
                'message' => 'No valid Microsoft Entra AppRole remains for this application',
            ];
        }

        $percentage = count($actions) * 100 / max(1, count($managedUsers));
        if (count($actions) > $this->directorySyncSettings->getMaximumDisableCount()
            || $percentage > $this->directorySyncSettings->getMaximumDisablePercentage()) {
            $result->disableStageBlocked = true;
            $result->warnings[] = sprintf(
                'Safety threshold blocked disabling %d account(s) (%.2f%% of managed users).',
                count($actions),
                $percentage
            );
            return;
        }

        foreach ($actions as $action) {
            $record = $action['record'];
            $uid = (int)$record['uid'];
            $label = (string)($record['username'] ?? ('uid=' . $uid));
            $record['disable'] = 1;
            $record[UserRepository::DISABLED_REASON_COLUMN_NAME] = $action['reason'];
            $record[UserRepository::LAST_SYNC_AT_COLUMN_NAME] = time();
            $record[UserRepository::LAST_SYNC_OK_COLUMN_NAME] = 1;
            $record[UserRepository::LAST_SYNC_MESSAGE_COLUMN_NAME] = $action['message'];
            $record['tstamp'] = time();
            if ($options->applyChanges) {
                $this->userRepository->updateUser($record);
            }
            $result->disabled++;
            $result->disabledUsers[] = $label . ' [uid=' . $uid . ']';
        }
    }

    /**
     * Optional migration mode for a newly installed extension.
     *
     * It considers only local accounts that have no Entra identity. An account whose username
     * or email matches an Entra user is left alone: that match is refused, and the account is
     * not absent from Entra. Two independent gates and at least one configured break-glass
     * account are required before any account can be disabled.
     *
     * @param array<string, DirectoryUser> $remoteUsers
     */
    protected function processUnlinkedUsers(array $remoteUsers, SyncOptions $options, SyncResult $result): void
    {
        if (!$this->directorySyncSettings->canDisableUnlinkedUsers() || !$options->allowDisableUnlinked) {
            return;
        }

        if (!$this->directorySyncSettings->hasProtectedAccountsConfigured()) {
            $result->disableStageBlocked = true;
            $result->warnings[] = 'Unlinked-user disabling was blocked because no protected break-glass UID or username is configured.';
            return;
        }

        $remoteLoginKeys = [];
        foreach ($remoteUsers as $remoteUser) {
            foreach ([$remoteUser->userPrincipalName, $remoteUser->email] as $candidate) {
                $candidate = strtolower(trim((string)$candidate));
                if ($candidate !== '') {
                    $remoteLoginKeys[$candidate] = true;
                }
            }
        }

        $candidates = [];
        foreach ($this->userRepository->findAllUnlinkedUsersExcludingDeleted() as $record) {
            if ($this->isLocalUserProtected($record)) {
                continue;
            }
            $username = strtolower(trim((string)($record['username'] ?? '')));
            $email = strtolower(trim((string)($record['email'] ?? '')));
            if (($username !== '' && isset($remoteLoginKeys[$username]))
                || ($email !== '' && isset($remoteLoginKeys[$email]))) {
                // Present in Entra. Automatic linking by username or email is refused, so this is not an absent account.
                continue;
            }
            $alreadyDisabledByThisReason = (int)($record['disable'] ?? 0) === 1
                && (string)($record[UserRepository::DISABLED_REASON_COLUMN_NAME] ?? '') === self::DISABLED_UNLINKED_NOT_IN_ENTRA;
            if (!$alreadyDisabledByThisReason) {
                $candidates[] = $record;
            }
        }

        if ($candidates === []) {
            return;
        }

        $localPopulation = count($this->userRepository->findAllManagedExcludingDeleted()) + count($this->userRepository->findAllUnlinkedUsersExcludingDeleted());
        $percentage = count($candidates) * 100 / max(1, $localPopulation);
        if (count($candidates) > $this->directorySyncSettings->getMaximumDisableCount()
            || $percentage > $this->directorySyncSettings->getMaximumDisablePercentage()) {
            $result->disableStageBlocked = true;
            $result->warnings[] = sprintf(
                'Safety threshold blocked disabling %d unlinked local account(s) (%.2f%% of local backend users).',
                count($candidates),
                $percentage
            );
            return;
        }

        foreach ($candidates as $record) {
            $uid = (int)($record['uid'] ?? 0);
            if ($uid <= 0) {
                continue;
            }
            $label = (string)($record['username'] ?? ('uid=' . $uid));
            $record['disable'] = 1;
            $record[UserRepository::DISABLED_REASON_COLUMN_NAME] = self::DISABLED_UNLINKED_NOT_IN_ENTRA;
            $record[UserRepository::LAST_SYNC_AT_COLUMN_NAME] = time();
            $record[UserRepository::LAST_SYNC_OK_COLUMN_NAME] = 1;
            $record[UserRepository::LAST_SYNC_MESSAGE_COLUMN_NAME] = 'Unlinked local account not found in Microsoft Entra application assignments';
            $record['tstamp'] = time();
            if ($options->applyChanges) {
                $this->userRepository->updateUser($record);
            }
            $result->disabled++;
            $result->disabledUsers[] = $label . ' [uid=' . $uid . '] - unlinked and not assigned in Entra';
        }
    }

    protected function finish(SyncResult $result, SyncOptions $options): SyncResult
    {
        $result->finish();
        try {
            $this->notificationService->notifyIfNeeded($result, $options->forceNotification);
        } catch (Throwable $exception) {
            $this->logger->error('Unable to send Microsoft Entra synchronization notification.', ['exception' => $exception]);
            $result->warnings[] = 'The synchronization notification email could not be sent.';
            $result->finish();
        }

        try {
            // Persist after notification so a mail failure is retained in the audit record.
            $this->runRepository->persist($result);
        } catch (Throwable $exception) {
            $this->logger->error('Unable to persist Microsoft Entra synchronization audit run.', ['exception' => $exception]);
            $result->warnings[] = 'The synchronization completed, but its audit record could not be persisted.';
            $result->finish();
        }
        return $result;
    }

    public function fetchUsersAssignedToApplication(): array
    {
        $applicationAccessToken = $this->authenticationService->getAccessToken();

        $servicePrincipal = $this->servicePrincipalService->getByApplicationId($applicationAccessToken, $this->oauth2ClientProviderSettings->getClientId());

        $roleValueMappedById = $this->buildRoleValueMap((array)($servicePrincipal['appRoles'] ?? []));

        if ($roleValueMappedById === []) {
            throw new RuntimeException('No enabled Microsoft Entra AppRole matching the configured TYPO3 prefix was found.', 1772301002);
        }

        $assignments = $this->servicePrincipalService->getAssignedToByApplicationId($applicationAccessToken, $this->oauth2ClientProviderSettings->getClientId());

        /** @var array<string, array{record: array<string,mixed>, roles: string[]}> $users */
        $users = [];
        /** @var array<string, array<string,mixed>> $directUserCache */
        $directUserCache = [];
        /** @var array<string, array<int, array<string,mixed>>> $groupUsersCache */
        $groupUsersCache = [];

        foreach ($assignments as $assignment) {
            if (!is_array($assignment)) {
                continue;
            }
            $roleId = strtolower((string)($assignment['appRoleId'] ?? ''));
            $roleValue = $roleValueMappedById[$roleId] ?? null;

            $principalId = strtolower(trim((string)($assignment['principalId'] ?? '')));
            $principalType = strtolower(trim((string)($assignment['principalType'] ?? '')));
            if ($principalId === '') {
                continue;
            }

            if ($principalType === 'user') {
                $record = $directUserCache[$principalId] ??= $this->userService->getById($applicationAccessToken, $principalId);
                $this->collectAssignedUser($users, $record, $roleValue);
                continue;
            }

            if ($principalType === 'group') {
                $groupUsers = $groupUsersCache[$principalId] ??= $this->userService->getDirectGroupUsers($applicationAccessToken, $principalId);
                foreach ($groupUsers as $record) {
                    if ($this->assignedUserRecordIsIncomplete($record)) {
                        $memberId = strtolower(trim((string)($record['id'] ?? '')));
                        if ($memberId === '') {
                            continue;
                        }
                        $record = $directUserCache[$memberId] ??= $this->userService->getById($applicationAccessToken, $memberId);
                    }
                    $this->collectAssignedUser($users, $record, $roleValue);
                }
            }
        }


        $result = [];

        $includeGuestUsers = $this->directorySyncSettings->includeGuestUsers();

        foreach ($users as $id => $aggregate) {
            $user = DirectoryUser::fromGraph(
                $applicationAccessToken,
                $aggregate['record'],
                $aggregate['roles'],
                $this->oauth2ClientProviderSettings->getTenant()
            );
            if ($user->id === '') {
                continue;
            }
            if (!$includeGuestUsers && strcasecmp($user->userType, 'Guest') === 0) {
                continue;
            }
            $result[$id] = $user;
        }
        ksort($result);

        return $result;
    }


    /**
     * A group member payload may omit fields that a direct user read returns.
     * A missing key is not a value: accountEnabled must not be read as disabled,
     * and a missing sign-in cutoff must not be read as "no sessions were revoked".
     *
     * @param array<string, mixed> $record
     */
    private function assignedUserRecordIsIncomplete(array $record): bool
    {
        return !array_key_exists('accountEnabled', $record)
            || !array_key_exists('signInSessionsValidFromDateTime', $record)
            || trim((string)($record['userPrincipalName'] ?? '')) === '';
    }

    /** @return array<string, string> appRole id => value */
    private function buildRoleValueMap(array $appRoles): array
    {
        $prefix = $this->directorySyncSettings->getAppRolePrefix();
        $result = [];
        foreach ($appRoles as $appRole) {
            if (!is_array($appRole) || !($appRole['isEnabled'] ?? false)) {
                continue;
            }
            $id = strtolower(trim((string)($appRole['id'] ?? '')));
            $value = trim((string)($appRole['value'] ?? ''));
            if ($id !== '' && $value !== '' && str_starts_with($value, $prefix)) {
                $result[$id] = $value;
            }
        }
        return $result;
    }


    /**
     * An assignment without a prefixed AppRole, such as Entra "Default Access", is kept with an empty role list
     * so the synchronization can reject it in the report.
     *
     * @param array<string, array{record: array<string,mixed>, roles: string[]}> $users
     * @param array<string,mixed> $record
     */
    private function collectAssignedUser(array &$users, array $record, ?string $roleValue): void
    {
        if ($roleValue === null || $roleValue === '') {
            $this->rememberUser($users, $record);
            return;
        }
        $this->mergeUser($users, $record, $roleValue);
    }

    /**
     * @param array<string, array{record: array<string,mixed>, roles: string[]}> $users
     * @param array<string,mixed> $record
     */
    private function rememberUser(array &$users, array $record): void
    {
        $id = strtolower(trim((string)($record['id'] ?? '')));
        if ($id === '' || isset($users[$id])) {
            return;
        }
        $users[$id] = ['record' => $record, 'roles' => []];
    }

    /**
     * @param array<string, array{record: array<string,mixed>, roles: string[]}> $users
     * @param array<string,mixed> $record
     */
    private function mergeUser(array &$users, array $record, string $roleValue): void
    {
        $id = strtolower(trim((string)($record['id'] ?? '')));
        if ($id === '') {
            return;
        }
        if (!isset($users[$id])) {
            $users[$id] = ['record' => $record, 'roles' => []];
        }
        $users[$id]['roles'][] = $roleValue;
        $users[$id]['roles'] = array_values(array_unique($users[$id]['roles']));
    }



    private function reportAppRoleAccessRefused(DirectoryUser $remoteUser, AppRoleAccessDecision $decision, SyncResult $result): void
    {
        $result->skipped++;
        $result->skippedUsers[] = $remoteUser->userPrincipalName . ' [' . $remoteUser->id . '] - no valid AppRole';
        $result->warnings[] = 'Refused to synchronize ' . $remoteUser->userPrincipalName
            . ' because no valid AppRole was present. Received: ' . $decision->receivedRoleList() . '.';
        $this->logger->warning('Microsoft Entra directory synchronization refused a user with no valid AppRole.', [
            'entraUserId' => $remoteUser->id,
            'userPrincipalName' => $remoteUser->userPrincipalName,
            'roles' => $decision->roles,
        ]);
    }

    /**
     * A username or email match is never a reason to link or to move an existing link.
     *
     * @param list<array<string, mixed>> $matches
     */
    private function reportLocalAccountMatchRefused(DirectoryUser $remoteUser, array $matches, SyncResult $result): void
    {
        $uids = [];
        foreach ($matches as $record) {
            $uid = (int)($record['uid'] ?? 0);
            $uids[] = $uid;
            $username = (string)($record['username'] ?? ('uid=' . $uid));
            $isAdmin = (int)($record['admin'] ?? 0) === 1;
            $existingObject = strtolower(trim((string)($record[UserRepository::IDENTITY_OBJECT_ID] ?? '')));
            $existingTenant = strtolower(trim((string)($record[UserRepository::IDENTITY_TENANT_ID] ?? '')));
            if ($existingObject !== '') {
                $result->warnings[] = sprintf(
                    'Refused to replace the Entra identifier of local account %s [uid=%d, admin=%s]. Existing identifier is %s in tenant %s. Remote identifier is %s in tenant %s.',
                    $username,
                    $uid,
                    $isAdmin ? 'yes' : 'no',
                    $existingObject,
                    $existingTenant,
                    $remoteUser->id,
                    $remoteUser->tenantId
                );
                $this->logger->error('Refused to rebind a TYPO3 account already linked to another Microsoft Entra identity.', [
                    'localUid' => $uid,
                    'username' => $username,
                    'admin' => $isAdmin,
                    'existingEntraUserId' => $existingObject,
                    'existingTenantId' => $existingTenant,
                    'entraUserId' => $remoteUser->id,
                    'tenantId' => $remoteUser->tenantId,
                    'userPrincipalName' => $remoteUser->userPrincipalName,
                ]);
                continue;
            }

            $result->warnings[] = sprintf(
                'Refused to link local account %s [uid=%d, admin=%s] by username or email. Remote identifier is %s in tenant %s.',
                $username,
                $uid,
                $isAdmin ? 'yes' : 'no',
                $remoteUser->id,
                $remoteUser->tenantId
            );
            $this->logger->error('Refused to link a TYPO3 account by username or email.', [
                'localUid' => $uid,
                'username' => $username,
                'admin' => $isAdmin,
                'entraUserId' => $remoteUser->id,
                'tenantId' => $remoteUser->tenantId,
                'userPrincipalName' => $remoteUser->userPrincipalName,
            ]);
        }

        $result->skipped++;
        $linkedConflict = false;
        foreach ($matches as $record) {
            if (trim((string)($record[UserRepository::IDENTITY_OBJECT_ID] ?? '')) !== '') {
                $linkedConflict = true;
                break;
            }
        }
        $phrase = $linkedConflict ? 'identity conflict with uid=' : 'local account match refused for uid=';
        $result->skippedUsers[] = $remoteUser->userPrincipalName . ' [' . $remoteUser->id . '] - ' . $phrase . implode(',', $uids);
    }

    public function isLocalUserProtected(array $record): bool
    {
        return $this->directorySyncSettings->isProtectedAccount(
            (int)($record['uid'] ?? 0),
            (string)($record['username'] ?? '')
        );
    }
}