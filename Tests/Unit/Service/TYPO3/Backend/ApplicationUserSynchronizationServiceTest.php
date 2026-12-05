<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Tests\Unit\Service\TYPO3\Backend;

use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings;
use Lex\Entra\Identity\Configuration\Oauth2ClientProviderSettings;
use Lex\Entra\Identity\Domain\Repository\Backend\DirectorySyncRunRepository;
use Lex\Entra\Identity\Domain\Repository\Backend\UserRepository;
use Lex\Entra\Identity\Service\MicrosoftEntra\Application\AuthenticationService;
use Lex\Entra\Identity\Service\MicrosoftEntra\Application\ServicePrincipalService;
use Lex\Entra\Identity\Service\MicrosoftEntra\Application\UserService;
use Lex\Entra\Identity\Service\TYPO3\Backend\ApplicationUserSynchronizationService;
use Lex\Entra\Identity\Service\TYPO3\Backend\AppRoleAccessDecision;
use Lex\Entra\Identity\Service\TYPO3\Backend\AppRoleAccessService;
use Lex\Entra\Identity\Service\TYPO3\Backend\AppRolesSynchronizationService;
use Lex\Entra\Identity\Service\TYPO3\Backend\DirectorySyncNotificationService;
use Lex\Entra\Identity\Service\TYPO3\Dto\MicrosoftEntra\DirectoryUser;
use Lex\Entra\Identity\Service\TYPO3\Dto\Synchronization\NullSynchronizationExtension;
use Lex\Entra\Identity\Service\TYPO3\Dto\Synchronization\SyncOptions;
use Lex\Entra\Identity\Service\TYPO3\Dto\Synchronization\SyncResult;
use Lex\Entra\Identity\Service\TYPO3\UserProfileImageSyncService;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use ReflectionClass;
use ReflectionMethod;
use TheNetworg\OAuth2\Client\Token\AccessToken;
use TYPO3\CMS\Core\Crypto\PasswordHashing\PasswordHashFactory;
use TYPO3\CMS\Core\Locking\LockFactory;

#[AllowMockObjectsWithoutExpectations]
final class ApplicationUserSynchronizationServiceTest extends TestCase
{
    private const string ENTRA_ID = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';
    private const string TENANT_ID = '11111111-1111-4111-8111-111111111111';

    private UserRepository&MockObject $userRepository;

    protected function setUp(): void
    {
        $this->userRepository = $this->createMock(UserRepository::class);
    }

    public function testProtectedAccountLinkedToADisabledEntraAccountIsNotDisabled(): void
    {
        $this->userRepository->method('findByEntraIdentifierExcludingDeleted')
            ->willReturn($this->linkedRecord(uid: 1, username: 'breakglass'));
        $this->userRepository->expects($this->once())
            ->method('updateUser')
            ->with($this->callback(static fn(array $record): bool => (int)$record['disable'] === 0
                && $record[UserRepository::DISABLED_REASON_COLUMN_NAME] === ''));

        $result = $this->synchronizeOne($this->remoteUser(accountEnabled: false));

        self::assertSame(0, $result->disabled);
        self::assertSame([], $result->disabledUsers);
        self::assertStringContainsString('Protected local account breakglass [uid=1]', implode("\n", $result->warnings));
    }

    public function testRegularAccountLinkedToADisabledEntraAccountIsDisabled(): void
    {
        $this->userRepository->method('findByEntraIdentifierExcludingDeleted')
            ->willReturn($this->linkedRecord(uid: 2, username: 'jane.doe@example.com'));
        $this->userRepository->expects($this->once())
            ->method('updateUser')
            ->with($this->callback(static fn(array $record): bool => (int)$record['disable'] === 1
                && $record[UserRepository::DISABLED_REASON_COLUMN_NAME] === 'entra_account_disabled'));

        $result = $this->synchronizeOne($this->remoteUser(accountEnabled: false));

        self::assertSame(1, $result->disabled);
    }

    private function synchronizeOne(DirectoryUser $remoteUser): SyncResult
    {
        $extensionSettings = new ExtensionSettings([
            'backend' => [
                'directorySync' => [
                    'enable' => 1,
                    'updateUsers' => 1,
                    'protectedUsernames' => 'breakglass',
                ],
            ],
        ]);

        $appRoleAccessService = $this->createMock(AppRoleAccessService::class);
        $appRoleAccessService->method('evaluate')->willReturn(new AppRoleAccessDecision(true, ['typo3.editor'], ['typo3.editor'], false));

        $service = new ApplicationUserSynchronizationService(
            $extensionSettings,
            $this->createMock(LockFactory::class),
            new Oauth2ClientProviderSettings(['options' => ['tenant' => self::TENANT_ID]]),
            $this->createMock(AuthenticationService::class),
            $this->createMock(ServicePrincipalService::class),
            $this->createMock(UserService::class),
            $this->createMock(UserProfileImageSyncService::class),
            $appRoleAccessService,
            $this->createMock(AppRolesSynchronizationService::class),
            $this->userRepository,
            (new ReflectionClass(DirectorySyncRunRepository::class))->newInstanceWithoutConstructor(),
            $this->createMock(PasswordHashFactory::class),
            (new ReflectionClass(DirectorySyncNotificationService::class))->newInstanceWithoutConstructor(),
            new NullSynchronizationExtension(),
        );
        $service->setLogger(new NullLogger());

        $result = new SyncResult(dryRun: false);
        $options = new SyncOptions(applyChanges: true, allowDisableMissing: false, allowDisableUnlinked: false, forceNotification: false);
        (new ReflectionMethod($service, 'synchronizeOne'))->invoke($service, $remoteUser, $options, $result);

        return $result;
    }

    /** @return array<string, mixed> */
    private function linkedRecord(int $uid, string $username): array
    {
        return [
            'uid' => $uid,
            'username' => $username,
            'admin' => 1,
            'disable' => 0,
            'usergroup' => '',
            UserRepository::DISABLED_REASON_COLUMN_NAME => '',
            UserRepository::IDENTITY_TENANT_ID => self::TENANT_ID,
            UserRepository::IDENTITY_OBJECT_ID => self::ENTRA_ID,
        ];
    }

    private function remoteUser(bool $accountEnabled): DirectoryUser
    {
        return new DirectoryUser(
            accessToken: $this->createMock(AccessToken::class),
            id: self::ENTRA_ID,
            tenantId: self::TENANT_ID,
            displayName: 'Break Glass',
            givenName: 'Break',
            surname: 'Glass',
            mail: 'breakglass@example.com',
            userPrincipalName: 'breakglass@example.com',
            roles: [],
            accountEnabled: $accountEnabled,
            preferredLanguage: null,
            userType: 'Member',
        );
    }
}
