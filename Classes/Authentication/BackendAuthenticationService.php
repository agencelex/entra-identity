<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Authentication;

use Exception;
use InvalidArgumentException;
use League\OAuth2\Client\Provider\ResourceOwnerInterface;
use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings;
use Lex\Entra\Identity\Configuration\Oauth2ClientProviderSettings;
use Lex\Entra\Identity\Domain\Model\EntraIdentity;
use Lex\Entra\Identity\Domain\Repository\Backend\UserRepository;
use Lex\Entra\Identity\Event\DelegatedBackendUserLookupEvent;
use Lex\Entra\Identity\Session\FreshAuthenticationGrant;
use Lex\Entra\Identity\Extension;
use Lex\Entra\Identity\Service\MicrosoftEntra\Delegated\AuthorizationStateService;
use Lex\Entra\Identity\Service\MicrosoftEntra\Delegated\ResourceOwnerService;
use Lex\Entra\Identity\Service\TYPO3\Backend\AppRoleAccessService;
use Lex\Entra\Identity\Session\SessionManager;
use Psr\EventDispatcher\EventDispatcherInterface;
use Psr\Http\Message\ResponseFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use TheNetworg\OAuth2\Client\Token\AccessToken;
use TYPO3\CMS\Backend\Routing\Exception\RouteNotFoundException;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Authentication\AbstractAuthenticationService;
use TYPO3\CMS\Core\Http\ImmediateResponseException;
use TYPO3\CMS\Core\Http\PropagateResponseException;
use TYPO3\CMS\Core\Http\ServerRequestFactory;
use TYPO3\CMS\Core\Session\Backend\Exception\SessionNotCreatedException;

#[Autoconfigure(public: true)]
class BackendAuthenticationService extends AbstractAuthenticationService
{
    protected ?ResourceOwnerInterface $remoteUser = null;
    protected string $action = '';

    public function __construct(
        protected readonly ResourceOwnerService   $resourceOwnerService,
        private readonly AuthorizationStateService $authorizationStateService,
        private readonly SessionManager           $sessionManager,
        private readonly UserRepository           $backendUserRepository,
        private readonly UriBuilder               $uriBuilder,
        private readonly ResponseFactoryInterface $responseFactory,
        private readonly EventDispatcherInterface $eventDispatcher,
        #[Autowire(expression: 'service("oauth2_client_provider_settings")')]
        private readonly Oauth2ClientProviderSettings $oauth2ClientProviderSettings,
        private readonly ExtensionSettings $extensionSettings,
        private readonly AppRoleAccessService $appRoleAccessService,
    ) {
    }

    /**
     * @return ?array
     * @throws Exception
     * @throws ImmediateResponseException
     * @throws RouteNotFoundException
     * @throws SessionNotCreatedException
     */
    public function getUser(): ?array
    {
        $request = $this->getRequest();
        if ($this->login['status'] !== 'login') {
            return null;
        }

        $getParameters = $request->getQueryParams();
        $postParameters = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        $loginProvider = $getParameters['loginProvider'] ?? null;
        if ($loginProvider !== Extension::LOGIN_PROVIDER) {
            return null;
        }

        $code = (string)($getParameters['code'] ?? '');
        $state = (string)($getParameters['state'] ?? '');
        $providerIdFromPost = (string)($postParameters['oauth2-provider'] ?? '');
        $providerIdFromGet = (string)($getParameters['oauth2-provider'] ?? '');
        $oauthProviderId = $providerIdFromPost ?: $providerIdFromGet;

        $this->action = !empty($oauthProviderId) && empty($code) && empty($state)
            ? 'authorize'
            : (!empty($providerIdFromGet) && !empty($code) && !empty($state) ? 'verify' : 'invalid');

        if ($this->action === 'authorize') {
            $this->authorize($request);
        }
        if ($this->action === 'verify') {
            return $this->verifyAndGetBackendUser($code, $state, $request);
        }

        $this->sessionManager->removeSessionData($request);
        return null;
    }

    public function authUser(): int
    {
        if ($this->action !== 'verify') {
            return 100;
        }

        if ($this->remoteUser instanceof ResourceOwnerInterface) {
            return 200;
        }

        return -100;
    }

    public function processLoginData(array &$loginData, string $passwordTransmissionStrategy = 'normal'): bool|int
    {
        $loginData['uname'] = $loginData['uname'] ?? '';
        $loginData['uident'] = $loginData['uident'] ?? '';

        return true;
    }

    /**
     * @throws ImmediateResponseException
     * @throws RouteNotFoundException
     * @throws SessionNotCreatedException
     */
    protected function authorize(ServerRequestInterface $request): void
    {

        // Store the redirect name and params for further use if provided
        $this->backupRedirectRequestParams($request);

        $state = $this->authorizationStateService->createAndStore($request);

        $overrideOptions = [
            ResourceOwnerService::OAUTH2_REDIRECT_URI_OPTION => $this->buildCallbackUri(),
            ResourceOwnerService::OAUTH2_AUTHORIZATION_STATE_OPTION => $state
        ];
        $authorizationUrl = $this->resourceOwnerService->buildAuthorizationUrl($overrideOptions);

        $response = $this->responseFactory->createResponse(302)->withHeader('location', $authorizationUrl);
        $response = $this->sessionManager->appendOAuth2CookieToResponse($response, $request);
        throw new PropagateResponseException($response, 1643006821);
    }

    /**
     * @throws RouteNotFoundException
     * @throws SessionNotCreatedException
     * @throws Exception|\Doctrine\DBAL\Exception
     */
    protected function verifyAndGetBackendUser(string $code, string $state, ServerRequestInterface $request): ?array
    {
        $isStateValid = $this->authorizationStateService->validateAndConsume($state, $request);

        if (!$isStateValid) {
            // Security error: potential CSRF attack
            $this->logger->error('Potential CSRF attack when authenticating with Microsoft Entry using OAuth2.');
            return null;
        }

        $accessToken = $this->resourceOwnerService->getAccessToken(
            $code,
            [
                ResourceOwnerService::OAUTH2_REDIRECT_URI_OPTION => $this->buildCallbackUri(),
            ]
        );
        if ($accessToken === null) {
            return null;
        }

        $this->remoteUser = $this->resourceOwnerService->getResourceOwner($accessToken);

        if ($this->remoteUser === null) {
            return null;
        }

        $claims = $this->remoteUser->toArray();
        $identity = EntraIdentity::tryFrom(
            (string)($claims['tid'] ?? ''),
            (string)($this->remoteUser->getId() ?: ($claims['oid'] ?? ''))
        );
        $configuredTenant = strtolower(trim($this->oauth2ClientProviderSettings->getTenant()));
        if ($identity === null || $identity->tenantId !== $configuredTenant) {
            $this->remoteUser = null;
            return null;
        }

        $typo3User = $this->backendUserRepository->findByEntraIdentity(
            tenantId: $identity->tenantId,
            objectId: $identity->objectId,
            additionalWhereExpression: $this->db_user['enable_clause']
        );

        $decision = null;
        if (!$this->isProtectedLocalAccount($typo3User)) {
            $decision = $this->appRoleAccessService->evaluate($claims['roles'] ?? null);
            if (!$decision->granted) {
                $this->logger->warning('Microsoft Entra backend login refused because no valid AppRole was present.', [
                    'userPrincipalName' => (string)($claims['preferred_username'] ?? $claims['upn'] ?? ''),
                    'entraObjectId' => $identity->objectId,
                    'roles' => $decision->roles,
                ]);
                $this->remoteUser = null;
                return null;
            }
        }

        /** @var DelegatedBackendUserLookupEvent $userLookupEvent */
        $userLookupEvent = $this->eventDispatcher->dispatch(new DelegatedBackendUserLookupEvent(
            $accessToken,
            $this->remoteUser,
            $typo3User,
            $this->db_user,
            $request
        ));
        $typo3User = $userLookupEvent->getTypo3User();

        if ($typo3User === null) {
            $this->remoteUser = null;
        } elseif ($decision !== null && $decision->granted) {
            $this->eventDispatcher->dispatch(new FreshAuthenticationGrant([
                'backendUserUid' => (int)$typo3User['uid'],
                'tenantId' => $identity->tenantId,
                'objectId' => $identity->objectId,
                'roles' => $decision->validRoles,
                'hasAdminRole' => $decision->hasAdminRole,
                'markedAt' => time(),
                'issuedAt' => $this->entraIssuedAt($accessToken, $claims),
            ], $request));
        }

        return $typo3User;
    }

    /**
     * ID token iat for the authentication that is about to open the TYPO3 session.
     *
     * The ID token claims are preferred. Resource-owner claims are only a fallback.
     * Zero means the cutoff comparison will use sessionStartedAt until a later
     * login stores an iat. The value is Entra's clock, not the TYPO3 server clock.
     *
     * @param array<string, mixed> $claims
     */
    private function entraIssuedAt(AccessToken $accessToken, array $claims): int
    {
        $idTokenClaims = $accessToken->getIdTokenClaims();
        $raw = is_array($idTokenClaims) ? ($idTokenClaims['iat'] ?? null) : null;
        $raw ??= $claims['iat'] ?? null;
        if (is_int($raw) && $raw > 0) {
            return $raw;
        }
        if ((is_string($raw) || is_float($raw)) && is_numeric($raw)) {
            $value = (int)$raw;

            return $value > 0 ? $value : 0;
        }

        return 0;
    }

    /**
     * @throws RouteNotFoundException
     */
    protected function buildCallbackUri(): string
    {
        return (string)$this->uriBuilder->buildUriFromRoute('login', [
            'loginProvider' => Extension::LOGIN_PROVIDER,
            'oauth2-provider' => Extension::OAUTH_PROVIDER_ID,
            // TYPO3\CMS\Core\Authentication\BackendUserAuthentication->formfield_status
            'login_status' => 'login',
            'commandLI' => 'attempt',
        ], UriBuilder::ABSOLUTE_URL);
    }

    protected function backupRedirectRequestParams(ServerRequestInterface $request): void
    {
        $redirect = $request->getQueryParams()['redirect'] ?? null;
        if($redirect) {
            $this->sessionManager->setAndSaveSessionData('redirect', $redirect, $request);
            $redirectParams = $request->getQueryParams()['redirectParams'] ?? [];
            if(!empty($redirectParams)) {
                $this->sessionManager->setAndSaveSessionData('redirectParams', $redirectParams, $request);
            }
        }
    }

    /**
     * @param array<string,mixed>|null $user
     */
    private function isProtectedLocalAccount(?array $user): bool
    {
        if ($user === null || (int)($user['uid'] ?? 0) <= 0) {
            return false;
        }

        return $this->extensionSettings->getDirectorySyncSettings()->isProtectedAccount(
            (int)$user['uid'],
            (string)($user['username'] ?? '')
        );
    }

    protected function getRequest(): ServerRequestInterface
    {
        $request = $GLOBALS['TYPO3_REQUEST'] ?? ServerRequestFactory::fromGlobals();
        if (!($request instanceof ServerRequestInterface)) {
            throw new InvalidArgumentException(
                sprintf('Request must implement "%s"', ServerRequestInterface::class),
                1643446001
            );
        }
        return $request;
    }
}