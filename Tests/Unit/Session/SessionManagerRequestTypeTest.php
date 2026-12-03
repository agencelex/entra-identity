<?php declare(strict_types=1);
namespace Lex\Entra\Identity\Tests\Unit\Session;

use Lex\Entra\Identity\Session\SessionManager;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder as Env;
use TYPO3\CMS\Core\Http\ServerRequest;

final class SessionManagerRequestTypeTest extends TestCase
{
    /**
     * @return iterable<string, array{int, string}>
     */
    public static function applicationTypes(): iterable
    {
        yield 'frontend' => [Env::REQUESTTYPE_FE, 'FE'];
        yield 'backend' => [Env::REQUESTTYPE_BE, 'BE'];
        yield 'install tool TYPO3 13 (BE | INSTALL)' => [Env::REQUESTTYPE_BE | Env::REQUESTTYPE_INSTALL, 'BE'];
        yield 'install tool TYPO3 14 (INSTALL only)' => [Env::REQUESTTYPE_INSTALL, 'BE'];
    }

    #[DataProvider('applicationTypes')]
    public function testInstallToolUsesBackendSession(int $type, string $expected): void
    {
        $sessionManager = new class extends SessionManager {
            public function exposeDetermineRequestType(\Psr\Http\Message\ServerRequestInterface $request): string
            {
                return $this->determineRequestType($request);
            }
        };
        $request = (new ServerRequest('https://example.com/'))->withAttribute('applicationType', $type);

        self::assertSame($expected, $sessionManager->exposeDetermineRequestType($request));
    }
}
