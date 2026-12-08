<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Tests\Unit\Security\SudoMode;

use Doctrine\DBAL\Result;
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
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use TYPO3\CMS\Backend\Security\SudoMode\Access\AccessClaim;
use TYPO3\CMS\Backend\Security\SudoMode\Access\AccessStorage;
use TYPO3\CMS\Backend\Security\SudoMode\Access\ServerRequestInstruction;
use TYPO3\CMS\Backend\Security\SudoMode\Event\SudoModeVerifyEvent;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Expression\ExpressionBuilder;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Http\PropagateResponseException;
use TYPO3\CMS\Core\Http\RequestFactory;
use TYPO3\CMS\Core\Session\UserSession;

#[AllowMockObjectsWithoutExpectations]
final class SudoModeVerifyListenerTest extends TestCase
{
    private const CLAIM = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';
    private const TENANT = '11111111-1111-4111-8111-111111111111';
    private const OBJECT = '22222222-2222-4222-8222-222222222222';
    private mixed $previousUser;

    protected function setUp(): void
    {
        $this->previousUser = $GLOBALS['BE_USER'] ?? null;
        unset($GLOBALS['BE_USER']);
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

    private function listener(bool $entra, ?string $policy = null): SudoModeVerifyListener
    {
        $settings = new ExtensionSettings([]);
        $repository = $this->createMock(UserRepository::class);
        $repository->method('findIdentityByBackendUser')->willReturn(['be_user' => 7, 'tenant_id' => self::TENANT, 'object_id' => self::OBJECT]);
        $user = $this->createMock(BackendUserAuthentication::class);
        $user->method('getUserId')->willReturn(7);
        $user->method('getOriginalUserIdWhenInSwitchUserMode')->willReturn(null);
        $session = $this->createMock(UserSession::class);
        $session->method('getIdentifier')->willReturn('session');
        $session->method('getUserId')->willReturn(7);
        $session->method('isAnonymous')->willReturn(false);
        $user->method('getSession')->willReturn($session);
        $user->method('getSessionData')->willReturnCallback(static fn(string $key): mixed => $entra && $key === 'lex_entra_identity_sudo_origin' ? [
            'uid' => 7, 'binding' => hash('sha256', 'session:7'), 'tenantId' => self::TENANT, 'objectId' => self::OBJECT,
        ] : null);
        $GLOBALS['BE_USER'] = $user;
        $claims = $this->createMock(AccessStorage::class);
        $claims->method('findClaimById')->willReturn($this->claim());
        $pool = $this->createMock(ConnectionPool::class);
        if ($policy !== null) {
            $row = $this->createMock(Result::class);
            $row->method('fetchAssociative')->willReturn(['payload' => json_encode([
                'claim' => self::CLAIM, 'policy' => $policy, 'tenantId' => self::TENANT, 'objectId' => self::OBJECT,
            ], JSON_THROW_ON_ERROR), 'expires' => time() + 60]);
            $read = $this->createMock(QueryBuilder::class);
            $delete = $this->createMock(QueryBuilder::class);
            $expr = $this->createMock(ExpressionBuilder::class);
            $expr->method('eq')->willReturn('condition');
            $expr->method('gt')->willReturn('expiry');
            foreach ([$read, $delete] as $qb) {
                $qb->method('expr')->willReturn($expr);
                $qb->method('createNamedParameter')->willReturn(':param');
                $qb->method('where')->willReturnSelf();
            }
            $read->method('select')->willReturnSelf();
            $read->method('from')->willReturnSelf();
            $read->method('executeQuery')->willReturn($row);
            $delete->method('delete')->willReturnSelf();
            $delete->method('executeStatement')->willReturn(1);
            $pool->method('getQueryBuilderForTable')->willReturnOnConsecutiveCalls($read, $delete);
        } else {
            $pool->expects(self::never())->method('getQueryBuilderForTable');
        }
        return new SudoModeVerifyListener(new SudoModeAuthenticationService(
            new SudoModeSettings($settings), new AuthenticationOriginService($repository, $settings),
            new SudoModeChallengeStore($pool), new SudoModeOidcService($settings, $this->createMock(RequestFactory::class)),
            $this->createMock(AppRoleAccessService::class), $claims, new ReauthenticationStrategy(),
            new SudoModeAuditLogger(new NullLogger())
        ));
    }

    public function testLocalPasswordIsLeftToCore(): void
    {
        $event = new SudoModeVerifyEvent($this->claim(), 'local-password', false);
        ($this->listener(false))($event);
        self::assertFalse($event->isVerified());
    }

    public function testInstallToolPasswordIsLeftToCore(): void
    {
        $event = new SudoModeVerifyEvent($this->claim(), 'install-password', true);
        ($this->listener(true))($event);
        self::assertFalse($event->isVerified());
    }

    public function testEntraSessionCannotFallBackToLocalPassword(): void
    {
        $event = new SudoModeVerifyEvent($this->claim(), 'local-password', false);
        $this->expectException(PropagateResponseException::class);
        ($this->listener(true))($event);
    }

    public function testMatchingProofIsRecognizedByCoreEvent(): void
    {
        $event = new SudoModeVerifyEvent($this->claim(), SudoModeAuthenticationService::PROOF_PREFIX . str_repeat('a', 64), false);
        ($this->listener(true, 'reauthentication-v1'))($event);
        self::assertTrue($event->isVerified());
    }

    public function testProofForAnotherPolicyIsRefused(): void
    {
        $event = new SudoModeVerifyEvent($this->claim(), SudoModeAuthenticationService::PROOF_PREFIX . str_repeat('a', 64), false);
        $this->expectException(PropagateResponseException::class);
        ($this->listener(true, 'old-policy'))($event);
    }
}
