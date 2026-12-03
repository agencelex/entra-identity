<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Tests\Unit\Controller\Backend;

use Lex\Entra\Identity\Configuration\Oauth2ClientProviderSettings;
use Lex\Entra\Identity\Controller\Backend\EntraLinkController;
use Lex\Entra\Identity\Domain\Repository\Backend\UserRepository;
use Lex\Entra\Identity\Service\MicrosoftEntra\Delegated\BackendUserAuthorizationStateService;
use Lex\Entra\Identity\Service\MicrosoftEntra\Delegated\ResourceOwnerService;
use Lex\Entra\Identity\Service\TYPO3\Backend\DelegatedUserSynchronizationService;
use Lex\Entra\Identity\Service\TYPO3\Dto\MicrosoftEntra\DelegatedUser;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use TheNetworg\OAuth2\Client\Provider\AzureResourceOwner;
use TheNetworg\OAuth2\Client\Token\AccessToken;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\UserAspect;
use TYPO3\CMS\Core\Http\ServerRequest;

#[AllowMockObjectsWithoutExpectations]
final class EntraLinkControllerTest extends TestCase
{
    private const string ENTRA_ID = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';
    private const string TENANT_ID = '11111111-1111-4111-8111-111111111111';
    private const string UPN = 'jane.doe@example.com';
    private const int BACKEND_USER_UID = 15;

    private ResourceOwnerService&MockObject $resourceOwnerService;
    private UriBuilder&MockObject $uriBuilder;
    private Context&MockObject $context;
    private BackendUserAuthorizationStateService&MockObject $stateService;
    private UserRepository&MockObject $userRepository;
    private DelegatedUserSynchronizationService&MockObject $backendUserService;

    protected function setUp(): void
    {
        $backendUser = $this->createMock(BackendUserAuthentication::class);
        $backendUser->user = ['uid' => self::BACKEND_USER_UID];
        $backendUser->userid_column = 'uid';
        $GLOBALS['BE_USER'] = $backendUser;

        $this->context = $this->createMock(Context::class);
        $this->context->method('hasAspect')->with('backend.user')->willReturn(true);
        $this->context->method('getAspect')->with('backend.user')->willReturn(new UserAspect($backendUser));

        $this->resourceOwnerService = $this->createMock(ResourceOwnerService::class);
        $this->uriBuilder = $this->createMock(UriBuilder::class);
        $this->stateService = $this->createMock(BackendUserAuthorizationStateService::class);
        $this->userRepository = $this->createMock(UserRepository::class);
        $this->backendUserService = $this->createMock(DelegatedUserSynchronizationService::class);
    }

    protected function tearDown(): void
    {
        unset($GLOBALS['BE_USER']);
        parent::tearDown();
    }

    public function testCallbackRefusesAnInvalidState(): void
    {
        $this->stateService->expects($this->once())
            ->method('validateAndConsume')
            ->with('state-token', $GLOBALS['BE_USER'], self::BACKEND_USER_UID)
            ->willReturn(false);
        $this->resourceOwnerService->expects($this->never())->method('getAccessToken');
        $this->backendUserService->expects($this->never())->method('linkUser');

        $response = $this->controller()->callback($this->callbackRequest());

        self::assertStringContainsString('Invalid state', (string)$response->getBody());
    }

    public function testCallbackSyncsWhenEntraIdentityAlreadyBelongsToTheCurrentUser(): void
    {
        $token = $this->createMock(AccessToken::class);
        $currentUser = ['uid' => self::BACKEND_USER_UID, 'username' => self::UPN];
        $this->prepareSuccessfulCallback($token);

        $this->userRepository->expects($this->once())
            ->method('findByEntraIdentity')
            ->with(self::TENANT_ID, self::ENTRA_ID)
            ->willReturn($currentUser);
        $this->userRepository->expects($this->never())->method('find');
        $this->backendUserService->expects($this->never())->method('linkUser');
        $this->backendUserService->expects($this->once())
            ->method('syncUser')
            ->willReturnCallback(function (DelegatedUser $remoteUser, array $userRecord) use ($token, $currentUser): void {
                self::assertSame(self::ENTRA_ID, $remoteUser->id);
                self::assertSame(self::UPN, $remoteUser->userPrincipalName);
                self::assertSame(self::UPN, $remoteUser->email);
                self::assertSame(['typo3.editor'], $remoteUser->roles);
                self::assertSame($token, $remoteUser->accessToken);
                self::assertSame($currentUser, $userRecord);
            });

        $response = $this->controller()->callback($this->callbackRequest());

        self::assertStringContainsString('Account linked', (string)$response->getBody());
    }

    public function testCallbackLinksTheCurrentUserWhenTheEntraIdentityIsUnknown(): void
    {
        $token = $this->createMock(AccessToken::class);
        $currentUser = ['uid' => self::BACKEND_USER_UID, 'username' => 'local-admin'];
        $this->prepareSuccessfulCallback($token);

        $this->userRepository->expects($this->once())
            ->method('findByEntraIdentity')
            ->with(self::TENANT_ID, self::ENTRA_ID)
            ->willReturn(null);
        $this->userRepository->expects($this->once())
            ->method('find')
            ->with(self::BACKEND_USER_UID)
            ->willReturn($currentUser);
        $this->backendUserService->expects($this->never())->method('syncUser');
        $this->backendUserService->expects($this->once())
            ->method('linkUser')
            ->willReturnCallback(function (DelegatedUser $remoteUser, array $userRecord) use ($token, $currentUser): void {
                self::assertSame(self::ENTRA_ID, $remoteUser->id);
                self::assertSame($token, $remoteUser->accessToken);
                self::assertSame($currentUser, $userRecord);
            });

        $response = $this->controller()->callback($this->callbackRequest());

        self::assertStringContainsString('Account linked', (string)$response->getBody());
    }

    public function testCallbackRefusesAnEntraIdentityAlreadyLinkedToAnotherUser(): void
    {
        $token = $this->createMock(AccessToken::class);
        $this->prepareSuccessfulCallback($token);

        $this->userRepository->expects($this->once())
            ->method('findByEntraIdentity')
            ->with(self::TENANT_ID, self::ENTRA_ID)
            ->willReturn(['uid' => 99, 'username' => 'other@example.com']);
        $this->userRepository->expects($this->never())->method('find');
        $this->backendUserService->expects($this->never())->method('syncUser');
        $this->backendUserService->expects($this->never())->method('linkUser');

        $response = $this->controller()->callback($this->callbackRequest());
        $body = (string)$response->getBody();

        self::assertStringContainsString('already linked to another TYPO3 user (uid=99)', $body);
        self::assertStringNotContainsString('Account linked', $body);
    }

    public function testCallbackDoesNotLinkWhenTheMicrosoftProfileHasNoObjectIdentifier(): void
    {
        $token = $this->createMock(AccessToken::class);
        $this->prepareSuccessfulCallback($token, ['oid' => '']);

        $this->userRepository->expects($this->never())->method('findByEntraIdentity');
        $this->userRepository->expects($this->never())->method('find');
        $this->backendUserService->expects($this->never())->method('syncUser');
        $this->backendUserService->expects($this->never())->method('linkUser');

        $response = $this->controller()->callback($this->callbackRequest());

        self::assertStringContainsString('no object identifier', (string)$response->getBody());
    }

    public function testCallbackDoesNotLinkWhenTheMicrosoftProfileHasNoTenantIdentifier(): void
    {
        $token = $this->createMock(AccessToken::class);
        $this->prepareSuccessfulCallback($token, ['tid' => '']);

        $this->userRepository->expects($this->never())->method('findByEntraIdentity');
        $this->backendUserService->expects($this->never())->method('linkUser');

        $response = $this->controller()->callback($this->callbackRequest());

        self::assertStringContainsString('no tenant identifier', (string)$response->getBody());
    }

    public function testCallbackRefusesAForeignTenant(): void
    {
        $token = $this->createMock(AccessToken::class);
        $this->prepareSuccessfulCallback($token, ['tid' => '22222222-2222-4222-8222-222222222222']);

        $this->userRepository->expects($this->never())->method('findByEntraIdentity');
        $this->backendUserService->expects($this->never())->method('linkUser');
        $this->backendUserService->expects($this->never())->method('syncUser');

        $response = $this->controller()->callback($this->callbackRequest());

        self::assertStringContainsString('not accepted', (string)$response->getBody());
    }

    public function testCallbackDoesNotLinkWhenTheCurrentBackendUserCannotBeLoaded(): void
    {
        $token = $this->createMock(AccessToken::class);
        $this->prepareSuccessfulCallback($token);

        $this->userRepository->method('findByEntraIdentity')->willReturn(null);
        $this->userRepository->expects($this->once())->method('find')->with(self::BACKEND_USER_UID)->willReturn(null);
        $this->backendUserService->expects($this->never())->method('syncUser');
        $this->backendUserService->expects($this->never())->method('linkUser');

        $response = $this->controller()->callback($this->callbackRequest());

        self::assertStringContainsString('could not be loaded', (string)$response->getBody());
    }

    private function controller(): EntraLinkController
    {
        return new EntraLinkController(
            $this->resourceOwnerService,
            $this->uriBuilder,
            $this->context,
            $this->stateService,
            $this->userRepository,
            $this->backendUserService,
            new Oauth2ClientProviderSettings([
                'options' => [
                    'clientId' => self::TENANT_ID,
                    'clientSecret' => 'secret',
                    'tenant' => self::TENANT_ID,
                    'scopes' => ['https://graph.microsoft.com/.default'],
                ],
            ]),
        );
    }

    private function callbackRequest(): ServerRequestInterface
    {
        return (new ServerRequest('https://example.test/typo3/microsoft-entra/link/callback', 'GET', null))
            ->withQueryParams([
                'code' => 'authorization-code',
                'state' => 'state-token',
            ]);
    }

    /** @param array<string, mixed> $claims */
    private function prepareSuccessfulCallback(AccessToken $token, array $claims = []): void
    {
        $this->stateService->method('validateAndConsume')->willReturn(true);
        $this->uriBuilder->method('buildUriFromRoute')->willReturn('https://example.test/callback');
        $this->resourceOwnerService->method('getAccessToken')->willReturn($token);
        $this->resourceOwnerService->method('getResourceOwner')->willReturn(new AzureResourceOwner(
            array_replace([
                'oid' => self::ENTRA_ID,
                'tid' => self::TENANT_ID,
                'upn' => self::UPN,
                'name' => 'Jane Doe',
                'given_name' => 'Jane',
                'family_name' => 'Doe',
                'preferred_username' => self::UPN,
                'verified_primary_email' => [self::UPN],
                'roles' => ['typo3.editor'],
            ], $claims),
            $token
        ));
    }
}
