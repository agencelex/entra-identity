<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\TYPO3\Backend;

use InvalidArgumentException;
use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings;
use Lex\Entra\Identity\Domain\Model\EntraIdentity;
use Lex\Entra\Identity\Domain\Repository\Backend\UserRepository;
use Lex\Entra\Identity\Service\MicrosoftEntra\Delegated\ResourceOwnerService;
use Lex\Entra\Identity\Service\TYPO3\AbstractTypo3Service;
use Lex\Entra\Identity\Service\TYPO3\Dto\MicrosoftEntra\DelegatedUser;
use Lex\Entra\Identity\Service\TYPO3\UserProfileImageSyncService;
use Throwable;
use TYPO3\CMS\Core\Crypto\PasswordHashing\PasswordHashFactory;
use TYPO3\CMS\Core\Utility\ArrayUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class DelegatedUserSynchronizationService extends AbstractTypo3Service
{
    public function __construct(
        protected readonly ExtensionSettings              $extensionSettings,
        protected readonly ResourceOwnerService           $resourceOwnerService,
        protected readonly UserProfileImageSyncService    $userProfileImageSyncService,
        protected readonly AppRolesSynchronizationService $appRolesSynchronizationService,
        protected readonly UserRepository                 $backendUserRepository
    ){}

    public function createAndLinkUser(DelegatedUser $remoteUser): ?array
    {
        $this->assertAcceptedIdentity($remoteUser);
        $userRecord = $this->createBasicUserRecord($remoteUser);
        $uid = $this->backendUserRepository->createUser($userRecord);
        $userRecord['uid'] = $uid;
        $stored = $this->backendUserRepository->find($uid);
        if (is_array($stored)) {
            $userRecord = $stored;
        }

        $this->linkUser($remoteUser, $userRecord);

        return $userRecord;
    }

    public function linkUser(DelegatedUser $remoteUser, array &$userRecord): void
    {
        $this->assertAcceptedIdentity($remoteUser);
        $this->backendUserRepository->linkIdentity(
            (int)($userRecord['uid'] ?? 0),
            $remoteUser->tenantId,
            $remoteUser->id,
            true
        );
        $userRecord[UserRepository::IDENTITY_TENANT_ID] = strtolower($remoteUser->tenantId);
        $userRecord[UserRepository::IDENTITY_OBJECT_ID] = strtolower($remoteUser->id);
        $userRecord[UserRepository::LINKED_AT_COLUMN_NAME] = time();

        $this->syncUser($remoteUser, $userRecord);
    }

    public function syncUser(DelegatedUser $remoteUser, array &$userRecord): void
    {
        $this->syncAccount($remoteUser, $userRecord);
        $this->syncProfile($remoteUser, $userRecord);
        $this->syncUsergroups($remoteUser, $userRecord);
        $this->syncMetadata($remoteUser, $userRecord);

        $this->backendUserRepository->updateUser($userRecord);
    }

    public function unlinkUser(array &$userRecord): void
    {
        $this->backendUserRepository->unlinkIdentity((int)($userRecord['uid'] ?? 0));
        ArrayUtility::mergeRecursiveWithOverrule(
            $userRecord,
            [
                UserRepository::IDENTIFIER_COLUMN_NAME => null,
                UserRepository::IDENTITY_TENANT_ID => '',
                UserRepository::IDENTITY_OBJECT_ID => '',
                UserRepository::LINKED_AT_COLUMN_NAME => 0,
                //UserRepository::LAST_SYNC_AT_COLUMN_NAME => 0,
                UserRepository::LAST_SYNC_OK_COLUMN_NAME => 0,
                UserRepository::LAST_ROLES_COLUMN_NAME => '',
                //UserRepository::LAST_SYNC_MESSAGE_COLUMN_NAME => '',
                'tstamp' => time()
            ]
        );

        $this->backendUserRepository->updateUser($userRecord);
    }

    protected function createBasicUserRecord(DelegatedUser $remoteUser): array
    {
        $saltingInstance = GeneralUtility::makeInstance(PasswordHashFactory::class)->getDefaultHashInstance('BE');


        $directorySyncSettings = $this->extensionSettings->getDirectorySyncSettings();

        return [
            'pid' => 0, // The be_users are generally on PID 0
            'username' => $remoteUser->userPrincipalName,
            'email' => $remoteUser->email,
            'crdate' => time(),
            'tstamp' => time(),
            'admin' => 0,
            'disable' => 0,
            'starttime' => 0,
            'endtime' => 0,
            'password' => $saltingInstance->getHashedPassword(md5(uniqid('', true))),
            'realName' => $remoteUser->displayName,
            'usergroup' => '',
            'lang' => $directorySyncSettings->getDefaultUserLanguage(),
            'options' => 3, // Mount from groups
        ];
    }

    protected function syncAccount(DelegatedUser $remoteUser, array &$userRecord): void
    {
        $now = time();
        $userRecord[UserRepository::LAST_SYNC_AT_COLUMN_NAME] = $now;
        $userRecord[UserRepository::LAST_SYNC_OK_COLUMN_NAME] = 1;
        $userRecord[UserRepository::LAST_SYNC_MESSAGE_COLUMN_NAME] = '';
        $userRecord[UserRepository::LAST_SEEN_AT_COLUMN_NAME] = $now;
        $userRecord[UserRepository::DISABLED_REASON_COLUMN_NAME] = '';
    }

    protected function syncProfile(DelegatedUser $remoteUser, array &$userRecord): void
    {
        $userRecord['realName'] = $remoteUser->displayName;
        $userRecord['email'] = $remoteUser->email;

        try {
            $newImageContent = $this->resourceOwnerService->fetchProfilePhoto($remoteUser->accessToken);
            $this->userProfileImageSyncService->sync($newImageContent, $userRecord, UserRepository::TABLE_NAME, UserRepository::AVATAR_COLUMN_NAME);
        } catch (Throwable $exception) {
            if ($exception->getCode() === 404) {
                $this->userProfileImageSyncService->sync(null, $userRecord, UserRepository::TABLE_NAME, UserRepository::AVATAR_COLUMN_NAME);
            } else {
                $this->logger->warning('Unable to fetch profile photo for ' . $remoteUser->userPrincipalName . ': ' . $exception->getMessage());
            }
        }

    }

    protected function syncUsergroups(DelegatedUser $remoteUser, array &$userRecord): void
    {
        $this->appRolesSynchronizationService->sync($remoteUser, $userRecord);
        $userRecord[UserRepository::LAST_ROLES_COLUMN_NAME] = implode(',', $remoteUser->roles);
    }

    protected function syncMetadata(DelegatedUser $remoteUser, array &$userRecord): void
    {
        $userRecord['tstamp'] = time();
    }

    private function assertAcceptedIdentity(DelegatedUser $remoteUser): void
    {
        $identity = EntraIdentity::tryFrom($remoteUser->tenantId, $remoteUser->id);
        $configuredTenant = strtolower(trim($this->extensionSettings->getOauth2ClientProviderSettings()->getTenant()));
        if ($identity === null || $identity->tenantId !== $configuredTenant) {
            throw new InvalidArgumentException('The Microsoft Entra tenant or object id is not accepted for this installation.', 1772611003);
        }
    }
}