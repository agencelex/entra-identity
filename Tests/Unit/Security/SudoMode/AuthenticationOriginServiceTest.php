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

    public function testClassifyWithoutBackendSession(): void
    {
        unset($GLOBALS['BE_USER']);
        $service = new AuthenticationOriginService($this->createMock(UserRepository::class), new ExtensionSettings([]));
        self::assertSame(AuthenticationOriginService::STATE_NO_SESSION, $service->classify());
    }

    public function testClassifyLinkedAccountWithoutRecordedOriginIsMissing(): void
    {
        $repository = $this->createMock(UserRepository::class);
        $repository->method('findIdentityByBackendUser')->willReturn(['be_user' => 7, 'tenant_id' => 't', 'object_id' => 'o']);
        $user = $this->createMock(BackendUserAuthentication::class);
        $user->user = ['username' => 'editor'];
        $user->method('getUserId')->willReturn(7);
        $user->method('getOriginalUserIdWhenInSwitchUserMode')->willReturn(null);
        $session = $this->createMock(UserSession::class);
        $session->method('getIdentifier')->willReturn('session');
        $session->method('getUserId')->willReturn(7);
        $session->method('isAnonymous')->willReturn(false);
        $user->method('getSession')->willReturn($session);
        $user->method('getSessionData')->willReturn(null);
        $previous = $GLOBALS['BE_USER'] ?? null;
        $GLOBALS['BE_USER'] = $user;
        try {
            $service = new AuthenticationOriginService($repository, new ExtensionSettings([]));
            self::assertSame(AuthenticationOriginService::STATE_MISSING, $service->classify());
        } finally {
            unset($GLOBALS['BE_USER']);
            if ($previous !== null) {
                $GLOBALS['BE_USER'] = $previous;
            }
        }
    }
}
