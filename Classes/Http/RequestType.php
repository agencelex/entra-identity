<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Http;

use Psr\Http\Message\ServerRequestInterface;
use RuntimeException;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;

/**
 * Version-independent answer to "which TYPO3 application handles this request?".
 *
 * Why not TYPO3\CMS\Core\Http\ApplicationType directly:
 * - TYPO3 13: the install tool flags its requests as REQUESTTYPE_BE | REQUESTTYPE_INSTALL,
 *   so ApplicationType::fromRequest()->isBackend() returns true.
 * - TYPO3 14: the install tool flags its requests as REQUESTTYPE_INSTALL only and
 *   ApplicationType::fromRequest() returns the new ApplicationType::INSTALL case,
 *   so isBackend() returns false.
 * - ApplicationType::INSTALL does not exist in TYPO3 13, so it cannot be referenced.
 *
 * This helper reads the raw "applicationType" bitmask with SystemEnvironmentBuilder
 * constants (available in both versions) and behaves identically on 13 and 14.
 */
final class RequestType
{
    /**
     * Frontend application request.
     */
    public static function isFrontend(ServerRequestInterface $request): bool
    {
        return self::has(self::resolve($request), SystemEnvironmentBuilder::REQUESTTYPE_FE);
    }

    /**
     * Strict backend application request (the install tool is excluded on every TYPO3 version).
     */
    public static function isBackend(ServerRequestInterface $request): bool
    {
        $type = self::resolve($request);

        return !self::has($type, SystemEnvironmentBuilder::REQUESTTYPE_FE)
            && self::has($type, SystemEnvironmentBuilder::REQUESTTYPE_BE)
            && !self::has($type, SystemEnvironmentBuilder::REQUESTTYPE_INSTALL);
    }

    /**
     * Standalone install tool request (typo3/install.php).
     */
    public static function isInstallTool(ServerRequestInterface $request): bool
    {
        $type = self::resolve($request);

        return !self::has($type, SystemEnvironmentBuilder::REQUESTTYPE_FE)
            && self::has($type, SystemEnvironmentBuilder::REQUESTTYPE_INSTALL);
    }

    /**
     * Backend or install tool request: the TYPO3 13 meaning of ApplicationType::isBackend().
     * Use this wherever the install tool must be treated like the backend (BE session, BE settings, ...).
     */
    public static function isBackendContext(ServerRequestInterface $request): bool
    {
        return self::isBackend($request) || self::isInstallTool($request);
    }

    /**
     * Same contract as ApplicationType::fromRequest(): a request without a valid
     * "applicationType" attribute was not created by a TYPO3 application.
     *
     * @throws RuntimeException
     */
    private static function resolve(ServerRequestInterface $request): int
    {
        $type = $request->getAttribute('applicationType');
        if (!is_int($type)) {
            // Request object has no valid type. Type is set by the Frontend / Backend / Install
            // application. If it's missing, we've not been called behind a legit TYPO3 application object.
            // This is bogus, we throw a generic RuntimeException that should not be caught.
            throw new RuntimeException('No valid attribute "applicationType" found in request object.', 1764770000);
        }

        return $type;
    }

    private static function has(int $type, int $flag): bool
    {
        return ($type & $flag) === $flag;
    }
}
