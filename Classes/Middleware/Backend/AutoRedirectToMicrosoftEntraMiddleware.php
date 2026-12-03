<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Middleware\Backend;

use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings;
use Lex\Entra\Identity\Extension;
use Lex\Entra\Identity\Http\RequestType;
use Lex\Entra\Identity\Utility\Ability\CanCreateCookie;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UriInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Http\RedirectResponse;

readonly class AutoRedirectToMicrosoftEntraMiddleware implements MiddlewareInterface
{
    use CanCreateCookie;

    protected array $extensionConfiguration;
    public function __construct(
        protected ExtensionSettings $extensionSettings,
        protected UriBuilder $uriBuilder,
    ){}

    /**
     * @inheritDoc
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        // Do not enforce SSO if the LEX Identity & Access is disabled for the Backend
        if(!$this->extensionSettings->isEnabled()) {
            return $handler->handle($request);
        }

        // Do not enforce SSO if the Login feature is disabled for the Backend
        if(!$this->extensionSettings->isLoginEnabled()) {
            return $handler->handle($request);
        }

        // Do not enforce SSO if the cooldown cookie is present
        // After a logout, the cookie is set by the middleware BackendLogoutCooldownMiddleware to prevent a redirect loop
        if ($this->hasLogoutCooldownCookie($request)) {
            return $handler->handle($request);
        }

        // Do not enforce SSO here if it's not a backend request
        if (!RequestType::isBackend($request)) {
            return $handler->handle($request);
        }

        // Do not enforce SSO here if it's not a request to view the login page
        if (strtoupper($request->getMethod()) !== 'GET' || !$this->isLoginRoute($request)) {
            return $handler->handle($request);
        }

        $queryParams = $request->getQueryParams();

        // Break-glass: Something happened, and we were redirected with the parameter bypass-sso=0 (/typo3/login?bypass-sso=0)
        if (($queryParams['bypass-sso'] ?? '') === '1') {
            return $handler->handle($request);
        }

        // Do not process if we are already in the OAuth2 flow
        if (!empty($queryParams['oauth2-provider'])) {
            return $handler->handle($request);
        }

        // If Entra returns an error (error, error_description...), we do not loop: native fallback
        if (!empty($queryParams['error']) || !empty($queryParams['error_description'])) {
            $fallback = $this->buildTypo3LoginUrl($request, ['bypass-sso' => '1']);
            return new RedirectResponse($fallback, 302);
        }

        // Respect of redirect=... (TYPO3 sometimes adds it to bring the user back after login)
        $mandatoryQueryParams = [
            'loginProvider' => Extension::LOGIN_PROVIDER,
            'oauth2-provider' => Extension::OAUTH_PROVIDER_ID,
            'login_status' => 'login',
            'commandLI' => 'attempt',
            'redirect' => $queryParams['redirect'] ?? '',
            'redirectParams' => $queryParams['redirectParams'] ?? []
        ];
        $mandatoryQueryParams = array_filter($mandatoryQueryParams, static fn(string|array|null $value) => !empty($value));

        $target = $this->buildTypo3LoginUrl($request, $mandatoryQueryParams);

        return new RedirectResponse($target, 302);
    }

    protected function hasLogoutCooldownCookie(ServerRequestInterface $request): bool
    {
        $cookieName = $this->getCookieName($this->isSecureRequest($request));
        return !empty($request->getCookieParams()[$cookieName] ?? '');
    }

    protected function isLoginRoute(ServerRequestInterface $request): bool
    {
        return ($request->getAttribute('routing')->getRouteName() === 'login') || str_ends_with(rtrim($request->getUri()->getPath(), '/'), '/login');
    }

    private function buildTypo3LoginUrl(ServerRequestInterface $request, array $params): UriInterface
    {
        return $this->uriBuilder->buildUriFromRoute('login', $params);
    }

    protected static function getRealCookieName(): string
    {
        return Extension::BE_COOLDOWN_COOKIE_NAME;
    }
}