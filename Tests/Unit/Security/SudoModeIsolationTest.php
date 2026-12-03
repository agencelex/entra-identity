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
}
