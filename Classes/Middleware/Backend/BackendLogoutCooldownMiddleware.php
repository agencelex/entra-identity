<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Middleware\Backend;

use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings;
use Lex\Entra\Identity\Extension;
use Lex\Entra\Identity\Http\RequestType;
use Lex\Entra\Identity\Utility\Ability\CanCreateCookie;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Symfony\Component\HttpFoundation\Cookie;
use TYPO3\CMS\Backend\Routing\UriBuilder;

class BackendLogoutCooldownMiddleware implements MiddlewareInterface
{
    use CanCreateCookie;

    private const DEFAULT_TTL = 180; // 3 min

    protected readonly array $extensionConfiguration;

    public function __construct(
        protected ExtensionSettings $extensionSettings,
        protected readonly UriBuilder $uriBuilder,
    )
    {}

    /**
     * @inheritDoc
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);

        // No logout cooldown if the LEX Identity & Access is disabled for the Backend
        if(!$this->extensionSettings->isEnabled()) {
            return $response;
        }

        // No logout cooldown if the Login feature is disabled
        if(!$this->extensionSettings->isLoginEnabled()) {
            return $response;
        }

        // Apply logout cooldown only on backend requests
        if (!RequestType::isBackend($request)) {
            return $response;
        }

        // Apply logout cooldown only on logout requests
        if (!$this->isLogoutRoute($request)) {
            return $response;
        }

        // It's a logout request, put a cookie to skip the SSO in the next request
        $ttl = $this->extensionSettings->getLogoutCooldownInSeconds();
        $lifetime = max(10, $ttl);
        $cookie = self::buildCookie(
            request: $request,
            value: (string)$lifetime,
            lifetime: $lifetime,
            cookieSameSite: Cookie::SAMESITE_LAX
        );

        return $response->withAddedHeader('Set-Cookie', (string)$cookie);
    }

    protected function isLogoutRoute(ServerRequestInterface $request): bool
    {
        return ($request->getAttribute('routing')->getRouteName() === 'logout') || str_ends_with($request->getUri()->getPath(), '/logout');
    }

    protected static function getRealCookieName(): string
    {
        return Extension::BE_COOLDOWN_COOKIE_NAME;
    }
}