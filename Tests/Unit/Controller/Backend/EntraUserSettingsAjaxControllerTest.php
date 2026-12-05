<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Tests\Unit\Controller\Backend;

use JsonException;
use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings as BackendExtensionSettings;
use Lex\Entra\Identity\Controller\Backend\EntraUserSettingsAjaxController;
use Lex\Entra\Identity\Domain\Repository\Backend\UserRepository;
use Lex\Entra\Identity\Service\TYPO3\Backend\DelegatedUserSynchronizationService;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\UserAspect;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Http\ServerRequest;

#[AllowMockObjectsWithoutExpectations]
final class EntraUserSettingsAjaxControllerTest extends TestCase
{
    private const int BACKEND_USER_UID = 15;

    private Context&MockObject $context;
    private UserRepository&MockObject $userRepository;
    private DelegatedUserSynchronizationService&MockObject $backendUserService;
    private BackendExtensionSettings&MockObject $extensionSettings;

    protected function setUp(): void
    {
        $this->context = $this->createMock(Context::class);
        $this->userRepository = $this->createMock(UserRepository::class);
        $this->backendUserService = $this->createMock(DelegatedUserSynchronizationService::class);
        $this->extensionSettings = $this->createMock(BackendExtensionSettings::class);
    }

    public function testUnlinkRefusesUnauthenticatedRequests(): void
    {
        $this->context->method('hasAspect')->with('backend.user')->willReturn(false);
        $this->userRepository->expects($this->never())->method('find');
        $this->backendUserService->expects($this->never())->method('unlinkUser');

        $response = $this->controller()->unlink(new ServerRequest());

        self::assertSame(401, $response->getStatusCode());
        self::assertSame(['error' => 'Not authenticated'], $this->decode($response));
    }

    public function testUnlinkRefusesWhenBackendUserIsNotLoggedIn(): void
    {
        $this->context->method('hasAspect')->with('backend.user')->willReturn(true);
        // A UserAspect without a user reports isLoggedIn() === false
        $this->context->method('getAspect')->with('backend.user')->willReturn(new UserAspect());
        $this->backendUserService->expects($this->never())->method('unlinkUser');

        $response = $this->controller()->unlink(new ServerRequest());

        self::assertSame(401, $response->getStatusCode());
        self::assertSame(['error' => 'Not authenticated'], $this->decode($response));
    }

    public function testUnlinkReturnsNotFoundWhenUserRecordIsMissing(): void
    {
        $this->authenticate();
        $this->userRepository->expects($this->once())
            ->method('find')
            ->with(self::BACKEND_USER_UID)
            ->willReturn(null);
        $this->backendUserService->expects($this->never())->method('unlinkUser');

        $response = $this->controller()->unlink(new ServerRequest());

        self::assertSame(404, $response->getStatusCode());
        self::assertSame(['error' => 'User not found'], $this->decode($response));
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function nonAdminValues(): iterable
    {
        yield 'int 0' => [0];
        yield 'string 0' => ['0'];
        yield 'null' => [null];
        yield 'bit 1 unset' => [2];
    }

    #[DataProvider('nonAdminValues')]
    public function testUnlinkIsForbiddenForNonAdminsWhenSettingIsEnabled(mixed $admin): void
    {
        $this->authenticate();
        $this->extensionSettings->method('hideUnlinkButtonToNonAdmins')->willReturn(true);
        $this->userRepository->method('find')->willReturn(['uid' => self::BACKEND_USER_UID, 'admin' => $admin]);
        $this->backendUserService->expects($this->never())->method('unlinkUser');

        $response = $this->controller()->unlink(new ServerRequest());

        self::assertSame(403, $response->getStatusCode());
        self::assertSame(['error' => 'User cannot be unlinked'], $this->decode($response));
    }

    public function testUnlinkIsForbiddenWhenAdminFieldIsMissingAndSettingIsEnabled(): void
    {
        $this->authenticate();
        $this->extensionSettings->method('hideUnlinkButtonToNonAdmins')->willReturn(true);
        $this->userRepository->method('find')->willReturn(['uid' => self::BACKEND_USER_UID]);
        $this->backendUserService->expects($this->never())->method('unlinkUser');

        $response = $this->controller()->unlink(new ServerRequest());

        self::assertSame(403, $response->getStatusCode());
    }

    /**
     * @return iterable<string, array{mixed}>
     */
    public static function adminValues(): iterable
    {
        yield 'int 1' => [1];
        yield 'string 1' => ['1'];
        yield 'bit 1 set with other bits' => [3];
    }

    #[DataProvider('adminValues')]
    public function testUnlinkIsAllowedForAdminsWhenSettingIsEnabled(mixed $admin): void
    {
        $this->authenticate();
        $userRecord = ['uid' => self::BACKEND_USER_UID, 'admin' => $admin];
        $this->extensionSettings->method('hideUnlinkButtonToNonAdmins')->willReturn(true);
        $this->userRepository->method('find')->willReturn($userRecord);
        $this->backendUserService->expects($this->once())
            ->method('unlinkUser')
            ->with($userRecord);

        $response = $this->controller()->unlink(new ServerRequest());

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['ok' => true], $this->decode($response));
    }

    public function testUnlinkIsAllowedForNonAdminsWhenSettingIsDisabled(): void
    {
        $this->authenticate();
        $userRecord = ['uid' => self::BACKEND_USER_UID, 'admin' => 0];
        $this->extensionSettings->method('hideUnlinkButtonToNonAdmins')->willReturn(false);
        $this->userRepository->method('find')->willReturn($userRecord);
        $this->backendUserService->expects($this->once())
            ->method('unlinkUser')
            ->with($userRecord);

        $response = $this->controller()->unlink(new ServerRequest());

        self::assertSame(200, $response->getStatusCode());
        self::assertSame(['ok' => true], $this->decode($response));
    }

    public function testUnlinkUsesTheStoredRecordAndIgnoresRequestPayload(): void
    {
        $this->authenticate();
        $this->extensionSettings->method('hideUnlinkButtonToNonAdmins')->willReturn(true);
        $this->userRepository->method('find')->willReturn(['uid' => self::BACKEND_USER_UID, 'admin' => 0]);
        $this->backendUserService->expects($this->never())->method('unlinkUser');

        $request = (new ServerRequest('https://example.com/typo3/ajax', 'POST'))
            ->withParsedBody(['admin' => 1, 'uid' => 1]);
        $response = $this->controller()->unlink($request);

        self::assertSame(403, $response->getStatusCode());
    }

    private function authenticate(): void
    {
        $backendUser = $this->createMock(BackendUserAuthentication::class);
        $backendUser->user = ['uid' => self::BACKEND_USER_UID];
        $backendUser->userid_column = 'uid';

        $this->context->method('hasAspect')->with('backend.user')->willReturn(true);
        $this->context->method('getAspect')->with('backend.user')->willReturn(new UserAspect($backendUser));
    }

    private function controller(): EntraUserSettingsAjaxController
    {
        return new EntraUserSettingsAjaxController(
            $this->createMock(ConnectionPool::class),
            $this->createMock(UriBuilder::class),
            $this->context,
            $this->userRepository,
            $this->backendUserService,
            $this->extensionSettings
        );
    }

    /**
     * @return array<string, mixed>
     * @throws JsonException
     */
    private function decode(ResponseInterface $response): array
    {
        return json_decode((string)$response->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }
}
