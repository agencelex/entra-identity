<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Tests\Unit\Service\MicrosoftEntra\Delegated;

use Lex\Entra\Identity\Service\MicrosoftEntra\Delegated\AuthorizationStateService;
use Lex\Entra\Identity\Session\SessionManager;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Http\ServerRequest;

#[AllowMockObjectsWithoutExpectations]
final class AuthorizationStateServiceTest extends TestCase
{
    public function testNoAnonymousSessionIsPersistedWhenNoStateWasStored(): void
    {
        $sessionManager = $this->createMock(SessionManager::class);
        $sessionManager->method('getSessionData')->willReturn(null);
        $sessionManager->expects($this->never())->method('setAndSaveSessionData');

        $service = new AuthorizationStateService($sessionManager);

        self::assertFalse($service->validateAndConsume('abc', new ServerRequest()));
    }

    public function testStoredDataWithoutStateIsRefusedWithoutWarning(): void
    {
        $sessionManager = $this->createMock(SessionManager::class);
        $sessionManager->method('getSessionData')->willReturn(['created_at' => time()]);
        $sessionManager->expects($this->once())->method('setAndSaveSessionData');

        $service = new AuthorizationStateService($sessionManager);

        self::assertFalse($service->validateAndConsume('', new ServerRequest()));
    }

    public function testMatchingStateIsAcceptedAndConsumed(): void
    {
        $sessionManager = $this->createMock(SessionManager::class);
        $sessionManager->method('getSessionData')->willReturn(['state' => 'abc', 'created_at' => time()]);
        $sessionManager->expects($this->once())
            ->method('setAndSaveSessionData')
            ->with('lex_entra_identity_state', null, self::anything());

        $service = new AuthorizationStateService($sessionManager);

        self::assertTrue($service->validateAndConsume('abc', new ServerRequest()));
    }
}
