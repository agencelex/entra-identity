<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Tests\Unit\Service\TYPO3\Backend;

use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings;
use Lex\Entra\Identity\Domain\Repository\Backend\RoleGroupMapRepository;
use Lex\Entra\Identity\Event\Backend\RolesExtractedFromMicrosoftEntraEvent;
use Lex\Entra\Identity\EventListener\Backend\SyncAdminStatusFromEntraRolesListener;
use Lex\Entra\Identity\Service\MicrosoftEntra\EntraRolesExtractor;
use Lex\Entra\Identity\Service\TYPO3\Backend\AppRolesSynchronizationService;
use Lex\Entra\Identity\Service\TYPO3\Dto\MicrosoftEntra\DirectoryUser;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use TheNetworg\OAuth2\Client\Token\AccessToken;

#[AllowMockObjectsWithoutExpectations]
final class AppRolesSynchronizationServiceTest extends TestCase
{
    private const int MANAGED_GROUP_EDITOR = 10;
    private const int MANAGED_GROUP_ADMIN = 11;
    private const int LOCAL_GROUP = 50;

    public function testProtectedAccountKeepsAdminFlagWhenTheAdminRoleIsMissing(): void
    {
        $record = $this->record(uid: 1, username: 'breakglass', admin: 1, usergroup: '');

        $this->service()->sync($this->remoteUser([]), $record);

        self::assertSame(1, $record['admin']);
    }

    public function testProtectedAccountKeepsManagedGroupsWhenNoRoleMapsToThem(): void
    {
        $record = $this->record(uid: 1, username: 'breakglass', admin: 0, usergroup: self::MANAGED_GROUP_EDITOR . ',' . self::LOCAL_GROUP);

        $this->service()->sync($this->remoteUser([]), $record);

        self::assertSame(self::MANAGED_GROUP_EDITOR . ',' . self::LOCAL_GROUP, $record['usergroup']);
    }

    public function testProtectedAccountMatchedByUidKeepsAdminFlag(): void
    {
        $record = $this->record(uid: 7, username: 'somebody', admin: 1, usergroup: '');

        $this->service()->sync($this->remoteUser(['typo3.editor']), $record);

        self::assertSame(1, $record['admin']);
        self::assertSame((string)self::MANAGED_GROUP_EDITOR, $record['usergroup']);
    }

    public function testProtectedAccountCanStillGainAdminFlagAndGroups(): void
    {
        $record = $this->record(uid: 1, username: 'breakglass', admin: 0, usergroup: (string)self::LOCAL_GROUP);

        $this->service()->sync($this->remoteUser(['typo3.admin']), $record);

        self::assertSame(1, $record['admin']);
        self::assertSame(self::MANAGED_GROUP_ADMIN . ',' . self::LOCAL_GROUP, $record['usergroup']);
    }

    public function testRegularAccountLosesAdminFlagAndManagedGroupsWhenRolesAreMissing(): void
    {
        $record = $this->record(uid: 2, username: 'jane.doe@example.com', admin: 1, usergroup: self::MANAGED_GROUP_EDITOR . ',' . self::LOCAL_GROUP);

        $this->service()->sync($this->remoteUser([]), $record);

        self::assertSame(0, $record['admin']);
        self::assertSame((string)self::LOCAL_GROUP, $record['usergroup']);
    }

    private function service(): AppRolesSynchronizationService
    {
        $extensionSettings = new ExtensionSettings([
            'backend' => [
                'directorySync' => [
                    'adminAppRole' => 'typo3.admin',
                    'enforceAdminRole' => 1,
                    'protectedUsernames' => 'breakglass',
                    'protectedUserUids' => '7',
                ],
            ],
        ]);

        $mapRepository = $this->createMock(RoleGroupMapRepository::class);
        $mapRepository->method('findAllManagedBeGroupUids')->willReturn([self::MANAGED_GROUP_EDITOR, self::MANAGED_GROUP_ADMIN]);
        $mapRepository->method('findBeGroupUidsForRoles')->willReturnCallback(
            static fn(array $roles): array => array_values(array_filter([
                in_array('typo3.editor', $roles, true) ? self::MANAGED_GROUP_EDITOR : null,
                in_array('typo3.admin', $roles, true) ? self::MANAGED_GROUP_ADMIN : null,
            ]))
        );

        $listener = new SyncAdminStatusFromEntraRolesListener($extensionSettings);
        $eventDispatcher = $this->createMock(EventDispatcherInterface::class);
        $eventDispatcher->method('dispatch')->willReturnCallback(
            static function (object $event) use ($listener): object {
                if ($event instanceof RolesExtractedFromMicrosoftEntraEvent) {
                    $listener($event);
                }
                return $event;
            }
        );

        return new AppRolesSynchronizationService(
            $extensionSettings,
            $mapRepository,
            $eventDispatcher,
            new EntraRolesExtractor(),
        );
    }

    /** @return array<string, mixed> */
    private function record(int $uid, string $username, int $admin, string $usergroup): array
    {
        return ['uid' => $uid, 'username' => $username, 'admin' => $admin, 'usergroup' => $usergroup];
    }

    /** @param string[] $roles */
    private function remoteUser(array $roles): DirectoryUser
    {
        return new DirectoryUser(
            accessToken: $this->createMock(AccessToken::class),
            id: 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa',
            tenantId: '11111111-1111-4111-8111-111111111111',
            displayName: 'Break Glass',
            givenName: 'Break',
            surname: 'Glass',
            mail: 'breakglass@example.com',
            userPrincipalName: 'breakglass@example.com',
            roles: $roles,
            accountEnabled: true,
            preferredLanguage: null,
            userType: 'Member',
        );
    }
}
