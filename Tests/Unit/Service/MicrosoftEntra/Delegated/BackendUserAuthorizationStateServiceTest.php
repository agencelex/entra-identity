<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Tests\Unit\Service\MicrosoftEntra\Delegated;

use Lex\Entra\Identity\Service\MicrosoftEntra\Delegated\BackendUserAuthorizationStateService;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Crypto\Random;

#[AllowMockObjectsWithoutExpectations]
final class BackendUserAuthorizationStateServiceTest extends TestCase
{
    private const string KEY = 'lex_entra_identity_link_state';
    private const int UID = 15;

    /** @var array<string, mixed> */
    private array $sessionData = [];

    private BackendUserAuthentication $backendUser;

    protected function setUp(): void
    {
        $backendUser = $this->createMock(BackendUserAuthentication::class);
        $backendUser->method('getSessionData')->willReturnCallback(fn(string $key): mixed => $this->sessionData[$key] ?? null);
        $backendUser->method('setAndSaveSessionData')->willReturnCallback(function (string $key, mixed $data): void {
            $this->sessionData[$key] = $data;
        });
        $this->backendUser = $backendUser;
    }

    public function testStateCreatedForAUserIsValidOnceForThatUser(): void
    {
        $service = $this->service();
        $state = $service->createAndStore($this->backendUser, self::UID);

        self::assertSame(32, strlen($state));
        self::assertSame(self::UID, $this->sessionData[self::KEY]['be_user']);
        self::assertTrue($service->validateAndConsume($state, $this->backendUser, self::UID));
        // One-time use
        self::assertFalse($service->validateAndConsume($state, $this->backendUser, self::UID));
    }

    public function testStateIsRefusedForAnotherBackendUser(): void
    {
        $service = $this->service();
        $state = $service->createAndStore($this->backendUser, self::UID);

        self::assertFalse($service->validateAndConsume($state, $this->backendUser, 99));
        self::assertNull($this->sessionData[self::KEY]);
    }

    public function testWrongStateIsRefusedAndConsumed(): void
    {
        $service = $this->service();
        $service->createAndStore($this->backendUser, self::UID);

        self::assertFalse($service->validateAndConsume('forged', $this->backendUser, self::UID));
        self::assertNull($this->sessionData[self::KEY]);
    }

    public function testExpiredStateIsRefused(): void
    {
        $this->sessionData[self::KEY] = ['state' => 'abc', 'created_at' => time() - 3600, 'be_user' => self::UID];

        self::assertFalse($this->service()->validateAndConsume('abc', $this->backendUser, self::UID));
    }

    public function testMalformedStoredDataIsRefusedWithoutWarning(): void
    {
        $this->sessionData[self::KEY] = ['created_at' => time(), 'be_user' => self::UID];

        self::assertFalse($this->service()->validateAndConsume('', $this->backendUser, self::UID));
    }

    public function testNothingIsWrittenWhenNoStateWasStored(): void
    {
        $backendUser = $this->createMock(BackendUserAuthentication::class);
        $backendUser->method('getSessionData')->willReturn(null);
        $backendUser->expects($this->never())->method('setAndSaveSessionData');

        self::assertFalse($this->service()->validateAndConsume('abc', $backendUser, self::UID));
    }

    private function service(): BackendUserAuthorizationStateService
    {
        return new BackendUserAuthorizationStateService(new Random());
    }
}
