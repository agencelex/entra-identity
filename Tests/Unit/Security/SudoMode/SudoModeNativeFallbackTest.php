<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Tests\Unit\Security\SudoMode;

use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings;
use Lex\Entra\Identity\Configuration\Backend\SudoModeSettings;
use Lex\Entra\Identity\Domain\Repository\Backend\UserRepository;
use Lex\Entra\Identity\EventListener\Backend\SudoModeVerifyListener;
use Lex\Entra\Identity\Security\SudoMode\SudoModeAuditLogger;
use Lex\Entra\Identity\Security\SudoMode\SudoModeAuthenticationService;
use Lex\Entra\Identity\Security\SudoMode\SudoModeChallengeStore;
use Lex\Entra\Identity\Security\SudoMode\Strategy\ReauthenticationStrategy;
use Lex\Entra\Identity\Service\MicrosoftEntra\Delegated\SudoModeOidcService;
use Lex\Entra\Identity\Service\TYPO3\Backend\AppRoleAccessService;
use Lex\Entra\Identity\Session\AuthenticationOriginService;
use Lex\Entra\Identity\Tests\Unit\Security\SudoMode\Support\RecordingLogger;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\LogLevel;
use TYPO3\CMS\Backend\Security\SudoMode\Access\AccessClaim;
use TYPO3\CMS\Backend\Security\SudoMode\Access\AccessStorage;
use TYPO3\CMS\Backend\Security\SudoMode\Access\ServerRequestInstruction;
use TYPO3\CMS\Backend\Security\SudoMode\Event\SudoModeVerifyEvent;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Http\PropagateResponseException;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Session\UserSession;

/** A linked account without a recorded Microsoft origin follows backend.sudoMode.missingOriginPolicy. */
#[AllowMockObjectsWithoutExpectations]
final class SudoModeNativeFallbackTest extends TestCase
{
    private const CLAIM = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';
    private const TENANT = '11111111-1111-4111-8111-111111111111';
    private const OBJECT = '22222222-2222-4222-8222-222222222222';
    private mixed $previousUser;
    private RecordingLogger $logger;

    protected function setUp(): void
    {
        $this->previousUser = $GLOBALS['BE_USER'] ?? null;
        unset($GLOBALS['BE_USER']);
        $this->logger = new RecordingLogger();
    }

    protected function tearDown(): void
    {
        if ($this->previousUser === null) {
            unset($GLOBALS['BE_USER']);
        } else {
            $GLOBALS['BE_USER'] = $this->previousUser;
        }
    }

    private function claim(): AccessClaim
    {
        return new AccessClaim($this->createMock(ServerRequestInstruction::class), time() + 300, null, self::CLAIM);
    }

    /** @param array<string, mixed> $sudoMode */
    private function listener(
        array $sudoMode = [],
        bool $linked = true,
        string $username = 'editor',
        bool $repositoryFails = false,
        ?int $switchedFrom = null,
        string $protectedUsernames = '',
    ): SudoModeVerifyListener {
        $settings = new ExtensionSettings(['backend' => ['sudoMode' => $sudoMode, 'directorySync' => ['protectedUsernames' => $protectedUsernames]]]);
        $repository = $this->createMock(UserRepository::class);
        if ($repositoryFails) {
            $repository->method('findIdentityByBackendUser')->willThrowException(new \RuntimeException('database unavailable'));
        } else {
            $repository->method('findIdentityByBackendUser')->willReturn(
                $linked ? ['be_user' => 7, 'tenant_id' => self::TENANT, 'object_id' => self::OBJECT] : null
            );
        }
        $user = $this->createMock(BackendUserAuthentication::class);
        $user->user = ['username' => $username];
        $user->method('getUserId')->willReturn(7);
        $user->method('getOriginalUserIdWhenInSwitchUserMode')->willReturn($switchedFrom);
        $session = $this->createMock(UserSession::class);
        $session->method('getIdentifier')->willReturn('session');
        $session->method('getUserId')->willReturn(7);
        $session->method('isAnonymous')->willReturn(false);
        $user->method('getSession')->willReturn($session);
        $user->method('getSessionData')->willReturn(null);
        $GLOBALS['BE_USER'] = $user;
        $pool = $this->createMock(ConnectionPool::class);
        $pool->expects(self::never())->method('getQueryBuilderForTable');
        return new SudoModeVerifyListener(new SudoModeAuthenticationService(
            new SudoModeSettings($settings), new AuthenticationOriginService($repository, $settings),
            new SudoModeChallengeStore($pool), new SudoModeOidcService($settings, $this->createMock(RequestFactory::class)),
            $this->createMock(AppRoleAccessService::class), $this->createMock(AccessStorage::class), new ReauthenticationStrategy(),
            new SudoModeAuditLogger($this->logger)
        ));
    }

    private function event(bool $installTool = false): SudoModeVerifyEvent
    {
        return new SudoModeVerifyEvent($this->claim(), 'local-password', $installTool);
    }

    public function testDefaultPolicyUsesNativeVerificationButLogsAWarning(): void
    {
        $event = $this->event();
        ($this->listener())($event);
        self::assertFalse($event->isVerified());
        self::assertSame(['native_fallback_used'], $this->logger->events());
        $record = $this->logger->records[0];
        self::assertSame(LogLevel::WARNING, $record['level']);
        self::assertSame('7', $record['context']['be_user']);
        self::assertSame(AuthenticationOriginService::STATE_MISSING, $record['context']['origin_state']);
        self::assertSame('native', $record['context']['fallback_policy']);
    }

    public function testRefusePolicyDeniesAndLogs(): void
    {
        $this->expectException(PropagateResponseException::class);
        try {
            ($this->listener(['missingOriginPolicy' => 'refuse']))($this->event());
        } finally {
            self::assertSame(['native_fallback_refused'], $this->logger->events());
            self::assertSame('refuse', $this->logger->records[0]['context']['fallback_policy']);
        }
    }

    public function testUnknownPolicyValueFailsClosed(): void
    {
        $this->expectException(PropagateResponseException::class);
        ($this->listener(['missingOriginPolicy' => 'natve']))($this->event());
    }

    public function testUnlinkedLocalAccountKeepsNativeVerificationInStrictMode(): void
    {
        $event = $this->event();
        ($this->listener(['missingOriginPolicy' => 'refuse'], linked: false))($event);
        self::assertFalse($event->isVerified());
        self::assertSame([], $this->logger->records);
    }

    public function testProtectedBreakGlassAccountKeepsNativeVerificationInStrictMode(): void
    {
        ($this->listener(['missingOriginPolicy' => 'refuse'], username: 'breakglass', protectedUsernames: 'breakglass'))($this->event());
        self::assertSame([], $this->logger->records);
    }

    public function testSwitchedUserKeepsNativeVerificationInStrictMode(): void
    {
        ($this->listener(['missingOriginPolicy' => 'refuse'], switchedFrom: 3))($this->event());
        self::assertSame([], $this->logger->records);
    }

    public function testNativeStrategyIsNotAffectedByThePolicy(): void
    {
        ($this->listener(['strategy' => 'native', 'missingOriginPolicy' => 'refuse']))($this->event());
        self::assertSame([], $this->logger->records);
    }

    public function testInstallToolPasswordIsNeverAffected(): void
    {
        ($this->listener(['missingOriginPolicy' => 'refuse']))($this->event(true));
        self::assertSame([], $this->logger->records);
    }

    /** @return iterable<string,array{string,bool}> */
    public static function classificationFailure(): iterable
    {
        yield 'native policy keeps legacy behavior' => ['native', false];
        yield 'strict policy is not downgraded' => ['refuse', true];
    }

    #[DataProvider('classificationFailure')]
    public function testStorageFailureFollowsThePolicy(string $policy, bool $refused): void
    {
        $listener = $this->listener(['missingOriginPolicy' => $policy], repositoryFails: true);
        if ($refused) {
            $this->expectException(PropagateResponseException::class);
        }
        $listener($this->event());
        self::assertContains('native_fallback_check_failed', $this->logger->events());
    }
}
