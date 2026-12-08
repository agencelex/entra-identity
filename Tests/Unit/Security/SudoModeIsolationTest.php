<?php declare(strict_types=1);
namespace Lex\Entra\Identity\Tests\Unit\Security;

use PHPUnit\Framework\TestCase;

final class SudoModeIsolationTest extends TestCase
{
    public function testCommunityDoesNotDisableNativeSudoVerification(): void
    {
        $root = dirname(__DIR__, 3);
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root . '/Classes', \FilesystemIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if ($file->getExtension() === 'php') {
                self::assertDoesNotMatchRegularExpression('/setVerificationRequired\s*\(\s*false\s*\)/', file_get_contents($file->getPathname()));
            }
        }
    }
    public function testSudoRoutesRequireAuthenticationExceptForCallbackRelay(): void
    {
        $root = dirname(__DIR__, 3);
        $routes = require $root . '/Configuration/Backend/Routes.php';
        $ajax = require $root . '/Configuration/Backend/AjaxRoutes.php';
        self::assertSame('public', $routes['lex_entra_identity_sudo_callback']['access']);
        self::assertArrayNotHasKey('access', $ajax['lex_entra_identity_sudo_start']);
        self::assertArrayNotHasKey('access', $ajax['lex_entra_identity_sudo_finish']);
        self::assertStringContainsString('PRIMARY KEY (identifier)', file_get_contents($root . '/ext_tables.sql'));
    }
}
