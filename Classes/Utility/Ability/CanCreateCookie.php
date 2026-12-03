<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Utility\Ability;

use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\HttpFoundation\Cookie;
use TYPO3\CMS\Core\Http\CookieHeaderTrait;
use TYPO3\CMS\Core\Http\CookieScope;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Security\JwtTrait;

trait CanCreateCookie
{
    use CookieHeaderTrait;
    use JwtTrait;

    public static function buildCookie(ServerRequestInterface $request, string $value, int $lifetime, ?CookieScope $cookieScope = null, string $cookieSameSite = Cookie::SAMESITE_STRICT): Cookie
    {
        // Get the domain to be used for the cookie (if any):
        $cookieScope ??= self::getCookieScope($request);
        $cookieSameSite = self::sanitizeSameSiteCookieValue($cookieSameSite);
        // Use the secure option when the current request is served by a secure connection:
        // SameSite "none" needs the secure option (only allowed on HTTPS)
        $secure = $cookieSameSite === Cookie::SAMESITE_NONE || self::isSecureRequest($request);

        return new Cookie(
            name: self::getCookieName($secure),
            value: $value,
            expire: $GLOBALS['EXEC_TIME'] + $lifetime,
            path: $cookieScope->path,
            // Host-Only cookies need to be provided without an explicit domain,
            // see https://datatracker.ietf.org/doc/html/rfc6265#section-4.1.2.3
            // and https://datatracker.ietf.org/doc/html/rfc6265#section-5.3
            // | * If the value of the Domain attribute is "example.com", the user agent will include the cookie
            // |   in the Cookie header when making HTTP requests to example.com, www.example.com, and www.corp.example.com
            // | * If the server omits the Domain attribute, the user agent will return the cookie only to the origin server.
            domain: $cookieScope->hostOnly || '__Host-' === self::getCookieSecurePrefix() ? null : $cookieScope->domain,
            secure: $secure,
            httpOnly: true,
            sameSite: $cookieSameSite
        );
    }

    /**
     * Returns the name that should be used for the cookie in the HTTP Response.
     */
    protected static function getCookieName(bool $secure): string
    {
        // Resolves cookie name dependent on whether TLS is used in the request and uses `__Secure-` prefix,
        // see https://developer.mozilla.org/en-US/docs/Web/HTTP/Cookies#cookie_prefixes
        $prefix = $secure ? self::getCookieSecurePrefix() : '';
        return $prefix . self::getRealCookieName();
    }

    protected static function isSecureRequest(ServerRequestInterface $request): bool
    {
        $normalizedParams = $request->getAttribute('normalizedParams');
        return $normalizedParams instanceof NormalizedParams && $normalizedParams->isHttps();
    }

    /**
     * Returns the domain and path to be used for setting cookies.
     * The information is taken from the value in $GLOBALS['TYPO3_CONF_VARS']['SYS']['cookieDomain'] if set,
     * otherwise the normalized request params are used.
     */
    protected static function getCookieScope(ServerRequestInterface $request): CookieScope
    {
        $normalizedParams = $request->getAttribute('normalizedParams');

        $cookieDomain = $GLOBALS['TYPO3_CONF_VARS']['SYS']['cookieDomain'] ?? '';

        if (!$cookieDomain) {
            return new CookieScope(
                domain: $normalizedParams->getRequestHostOnly(),
                hostOnly: true,
                // If no cookie domain is set, use the base path
                path: $normalizedParams->getSitePath(),
            );
        }

        if ($cookieDomain[0] === '/') {
            $match = [];
            $matchCount = @preg_match($cookieDomain, $normalizedParams->getRequestHostOnly(), $match);

            if ($matchCount === false || $matchCount === 0) {
                return new CookieScope(
                    domain: $normalizedParams->getRequestHostOnly(),
                    hostOnly: true,
                    // If no cookie domain could be matched, use the base path
                    path: $normalizedParams->getSitePath(),
                );
            }
            $cookieDomain = $match[0];
        }

        return new CookieScope(
            // Normalize cookie domain by removing leading and trailing dots,
            // see https://www.rfc-editor.org/rfc/rfc6265#section-4.1.2.3
            // > Note that a leading %x2E ("."), if present, is ignored even though that character is not permitted,
            // > but a trailing %x2E ("."), if present, will cause the user agent to ignore the attribute.
            domain: trim($cookieDomain, '.'),
            hostOnly: false,
            path: '/',
        );
    }

    protected static function getCookieSecurePrefix(): string
    {
        // Most secure we can set. See https://developer.mozilla.org/en-US/docs/Web/HTTP/Cookies#cookie_prefixes
        return '__Host-';
    }

    protected static abstract function getRealCookieName(): string;

    protected static function sanitizeSameSiteCookieValue(string $cookieSameSite): string
    {
        if (!in_array($cookieSameSite, [Cookie::SAMESITE_STRICT, Cookie::SAMESITE_LAX, Cookie::SAMESITE_NONE], true)) {
            $cookieSameSite = Cookie::SAMESITE_STRICT;
        }
        return $cookieSameSite;
    }
}
