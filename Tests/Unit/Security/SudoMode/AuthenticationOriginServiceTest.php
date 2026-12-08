<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Tests\Unit\Security\SudoMode;

use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings;
use Lex\Entra\Identity\Domain\Repository\Backend\UserRepository;
use Lex\Entra\Identity\Session\AuthenticationOriginService;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Session\UserSession;

#[AllowMockObjectsWithoutExpectations]
final class AuthenticationOriginServiceTest extends TestCase
{
    public function testLinkedAccountWithoutFreshLoginIsNotAnEntraSession(): void
    {
        $repository = $this->createMock(UserRepository::class);
        $repository->expects(self::never())->method('findIdentityByBackendUser');
        $user = $this->createMock(BackendUserAuthentication::class);
        $user->method('getSessionData')->willReturn(null);
        $service = new AuthenticationOriginService($repository, new ExtensionSettings([]));
        self::assertNull($service->get($user));
        $user->expects(self::once())->method('setAndSaveSessionData')->with('lex_entra_identity_sudo_origin', null);
        $service->record($user, null);
    }

    public function testSessionSubstitutionIsRefused(): void
    {
        $user = $this->createMock(BackendUserAuthentication::class);
        $user->method('getUserId')->willReturn(7);
        $session = $this->createMock(UserSession::class);
        $session->method('getIdentifier')->willReturn('new-session');
        $user->method('getSession')->willReturn($session);
        $user->method('getSessionData')->willReturn(['uid' => 7, 'binding' => hash('sha256', 'old-session:7')]);
        $service = new AuthenticationOriginService($this->createMock(UserRepository::class), new ExtensionSettings([]));
        self::assertNull($service->get($user));
    }
}
