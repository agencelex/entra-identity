<?php declare(strict_types=1);
namespace Lex\Entra\Identity\Tests\Unit\Http;

use Lex\Entra\Identity\Http\RequestType;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder as Env;
use TYPO3\CMS\Core\Http\ServerRequest;

final class RequestTypeTest extends TestCase
{
    /**
     * @return iterable<string, array{int, bool, bool, bool, bool}>
     *   applicationType, isFrontend, isBackend, isInstallTool, isBackendContext
     */
    public static function applicationTypes(): iterable
    {
        yield 'frontend' => [Env::REQUESTTYPE_FE, true, false, false, false];
        yield 'backend' => [Env::REQUESTTYPE_BE, false, true, false, true];
        yield 'backend ajax' => [Env::REQUESTTYPE_BE | Env::REQUESTTYPE_AJAX, false, true, false, true];
        yield 'install tool TYPO3 13 (BE | INSTALL)' => [Env::REQUESTTYPE_BE | Env::REQUESTTYPE_INSTALL, false, false, true, true];
        yield 'install tool TYPO3 14 (INSTALL only)' => [Env::REQUESTTYPE_INSTALL, false, false, true, true];
    }

    #[DataProvider('applicationTypes')]
    public function testResolvesApplicationType(int $type, bool $frontend, bool $backend, bool $install, bool $backendContext): void
    {
        $request = (new ServerRequest('https://example.com/'))->withAttribute('applicationType', $type);

        self::assertSame($frontend, RequestType::isFrontend($request), 'isFrontend');
        self::assertSame($backend, RequestType::isBackend($request), 'isBackend');
        self::assertSame($install, RequestType::isInstallTool($request), 'isInstallTool');
        self::assertSame($backendContext, RequestType::isBackendContext($request), 'isBackendContext');
    }

    public function testRequestWithoutApplicationTypeIsRejected(): void
    {
        $this->expectException(RuntimeException::class);
        RequestType::isBackend(new ServerRequest('https://example.com/'));
    }
}
