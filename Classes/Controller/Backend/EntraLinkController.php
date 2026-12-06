<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Controller\Backend;

use Lex\Entra\Identity\Configuration\Oauth2ClientProviderSettings;
use Lex\Entra\Identity\Domain\Model\EntraIdentity;
use Lex\Entra\Identity\Domain\Repository\Backend\UserRepository;
use Lex\Entra\Identity\Service\MicrosoftEntra\Delegated\BackendUserAuthorizationStateService;
use Lex\Entra\Identity\Service\MicrosoftEntra\Delegated\ResourceOwnerService;
use Lex\Entra\Identity\Service\TYPO3\Backend\DelegatedUserSynchronizationService;
use Lex\Entra\Identity\Service\TYPO3\Dto\MicrosoftEntra\DelegatedUser;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use TheNetworg\OAuth2\Client\Provider\AzureResourceOwner;
use TheNetworg\OAuth2\Client\Token\AccessToken;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\UserAspect;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\Security\ContentSecurityPolicy\ConsumableNonce;
use TYPO3\CMS\Core\Security\ContentSecurityPolicy\Directive;

#[Autoconfigure(public: true)]
final readonly class EntraLinkController
{
    public function __construct(
        private ResourceOwnerService                $resourceOwnerService,
        private UriBuilder                          $uriBuilder,
        private Context                             $context,
        private BackendUserAuthorizationStateService $stateService,
        private UserRepository                      $backendUserRepository,
        private DelegatedUserSynchronizationService $backendUserService,
        #[Autowire(expression: 'service("oauth2_client_provider_settings")')]
        private Oauth2ClientProviderSettings        $oauth2ClientProviderSettings,
    ) {}

    public function start(ServerRequestInterface $request): ResponseInterface
    {
        $backendUserUid = $this->getBackendUserUid();
        $backendUser = $this->getBackendUser();
        if(!$backendUserUid || $backendUser === null) {
            return new HtmlResponse($this->closeHtml(false, 'You must be logged into the backend to link your account.', $request));
        }

        $mode = (string)(($request->getQueryParams()['mode'] ?? 'link'));
        $prompt = ($mode === 'resync') ? 'select_account' : 'select_account';

        $callbackUrl = (string)$this->uriBuilder->buildUriFromRoute(
            'lex_entra_identity_link_callback',
            [],
            UriBuilder::ABSOLUTE_URL
        );

        // Stored in the TYPO3 backend user session (already carried by the backend cookie), bound to this user
        $state = $this->stateService->createAndStore($backendUser, $backendUserUid);

        $overrideOptions = [
            ResourceOwnerService::OAUTH2_REDIRECT_URI_OPTION => $callbackUrl,
            ResourceOwnerService::OAUTH2_AUTHORIZATION_STATE_OPTION => $state,
            // "Link" in a ministry context -> the user is forced to choose their account
            'prompt' => $prompt,
        ];

        $authorizationUrl = $this->resourceOwnerService->buildAuthorizationUrl($overrideOptions);

        return new RedirectResponse($authorizationUrl, 302);
    }

    public function callback(ServerRequestInterface $request): ResponseInterface
    {
        $backendUserUid = $this->getBackendUserUid();
        $backendUser = $this->getBackendUser();
        if(!$backendUserUid || $backendUser === null) {
            return new HtmlResponse($this->closeHtml(false, 'Session backend expired. Please reconnect and try again.', $request));
        }

        $backendUserUid = (int)$backendUserUid;

        $q = $request->getQueryParams();
        $error = (string)($q['error'] ?? '');
        if ($error !== '') {
            $desc = (string)($q['error_description'] ?? $error);
            return new HtmlResponse($this->closeHtml(false, 'Microsoft Entra returned an error: ' . $desc, $request));
        }

        $code = (string)($q['code'] ?? '');
        $state = (string)($q['state'] ?? '');
        if ($code === '' || $state === '') {
            return new HtmlResponse($this->closeHtml(false, 'Missing parameters (code/state).', $request));
        }

        if (!$this->stateService->validateAndConsume($state, $backendUser, $backendUserUid)) {
            return new HtmlResponse($this->closeHtml(false, 'Invalid state. Please try again.', $request));
        }

        $callbackUrl = (string)$this->uriBuilder->buildUriFromRoute(
            'lex_entra_identity_link_callback',
            [],
            UriBuilder::ABSOLUTE_URL
        );

        $accessToken = $this->resourceOwnerService->getAccessToken($code, [
            ResourceOwnerService::OAUTH2_REDIRECT_URI_OPTION => $callbackUrl,
        ]);

        if (!$accessToken instanceof AccessToken) {
            return new HtmlResponse($this->closeHtml(false, 'Unable to obtain a Microsoft access token.', $request));
        }

        $resourceOwner = $this->resourceOwnerService->getResourceOwner($accessToken);
        if (!$resourceOwner instanceof AzureResourceOwner) {
            return new HtmlResponse($this->closeHtml(false, 'Failed to retrieve Microsoft user profile (Graph /me).', $request));
        }

        $remoteUserData = $resourceOwner->toArray();
        $roles = $remoteUserData['roles'] ?? [];
        $remoteUser = DelegatedUser::fromGraph($accessToken, $remoteUserData, is_array($roles) ? $roles : []);

        try {
            if ($remoteUser->id === '') {
                return new HtmlResponse($this->closeHtml(false, 'Microsoft profile has no object identifier.', $request));
            }
            if ($remoteUser->tenantId === '') {
                return new HtmlResponse($this->closeHtml(false, 'Microsoft profile has no tenant identifier.', $request));
            }
            $identity = EntraIdentity::tryFrom($remoteUser->tenantId, $remoteUser->id);
            $configuredTenant = strtolower(trim($this->oauth2ClientProviderSettings->getTenant()));
            if ($identity === null || $identity->tenantId !== $configuredTenant) {
                return new HtmlResponse($this->closeHtml(false, 'This Microsoft Entra tenant is not accepted by this installation.', $request));
            }

            // Prevent the same Entra account from being linked to 2 TYPO3 users.
            // The access token is already carried by DelegatedUser; linkUser() and syncUser() take only that user and the local record.
            $userRecord = $this->backendUserRepository->findByEntraIdentity($identity->tenantId, $identity->objectId);
            if (is_array($userRecord)) {
                $existing = (int)($userRecord['uid'] ?? 0);
                if ($existing > 0 && $existing !== $backendUserUid) {
                    return new HtmlResponse($this->closeHtml(false, 'This Entra account is already linked to another TYPO3 user.', $request));
                }
                if ($existing === $backendUserUid) {
                    $this->backendUserService->syncUser($remoteUser, $userRecord);
                    return new HtmlResponse($this->closeHtml(true, 'Account linked', $request));
                }
            }

            $userRecord = $this->backendUserRepository->find($backendUserUid);
            if (!is_array($userRecord)) {
                return new HtmlResponse($this->closeHtml(false, 'The current TYPO3 backend user could not be loaded.', $request));
            }
            $this->backendUserService->linkUser($remoteUser, $userRecord);

            return new HtmlResponse($this->closeHtml(true, 'Account linked', $request));

        } catch (\Throwable $e) {
            return new HtmlResponse($this->closeHtml(false, 'Failed to link/sync account: ' . $e->getMessage(), $request));
        }
    }

    private function closeHtml(bool $success, string $message, ServerRequestInterface $request): string
    {
        $payload = json_encode([
            'source' => 'lex_entra_identity',
            'type' => 'entraLinkResult',
            'success' => $success,
            'message' => $message,
        ], JSON_THROW_ON_ERROR | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_APOS);

        $safeMessage = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $nonceString = $this->generateNonce($request);

        return <<<HTML
<!doctype html>
<html lang="fr">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body>
    <p>{$safeMessage}</p>
    <script nonce="{$nonceString}">
    (function() {
        let payload = {$payload};
        try {
            if (window.opener && !window.opener.closed) {
              window.opener.postMessage(payload, window.location.origin);
            }
        } catch (e) {}
        try { window.close(); } catch (e) {}
        setTimeout(function(){ window.location.href = 'about:blank'; }, 150);
    })();
    </script>
</body>
</html>
HTML;
    }

    private function getBackendUserUid(): int|bool
    {
        if($this->context->hasAspect('backend.user')) {
            /** @var UserAspect $backendUserAspect */
            $backendUserAspect = $this->context->getAspect('backend.user');
            // Double-check that the user is logged in the backend
            if($backendUserAspect->isLoggedIn()) {
                return (int)$backendUserAspect->get('id');
            }
        }

        return false;
    }

    private function getBackendUser(): ?BackendUserAuthentication
    {
        $backendUser = $GLOBALS['BE_USER'] ?? null;
        return $backendUser instanceof BackendUserAuthentication ? $backendUser : null;
    }

    private function generateNonce(ServerRequestInterface $request): string
    {
        $nonceString = '';
        $nonceAttribute = $request->getAttribute('nonce');

        // 1. Vérifier si TYPO3 fournit un gestionnaire de Nonce (généralement actif par défaut en Backend)
        if ($nonceAttribute instanceof ConsumableNonce) {
            // Déclarer à TYPO3 que ce jeton va être consommé spécifiquement pour un script inline
            $nonceString = $nonceAttribute->consumeInline(Directive::ScriptSrcElem);
        }

        return $nonceString;
    }
}