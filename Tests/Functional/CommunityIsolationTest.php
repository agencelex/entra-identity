<?php declare(strict_types=1);
namespace Lex\Entra\Identity\Tests\Functional;
use PHPUnit\Framework\TestCase;
final class CommunityIsolationTest extends TestCase
{
    public function testCommunitySchemaAndMiddlewareDoNotRequirePremium(): void
    {
        $root = dirname(__DIR__, 2);
        self::assertStringNotContainsString('tx_lexentraidentitypremium_', file_get_contents($root . '/ext_tables.sql'));
        self::assertStringNotContainsString('sessionGovernance', file_get_contents($root . '/ext_conf_template.txt'));
        self::assertArrayNotHasKey('lex/entra-identity-premium/backend/session-guard', (require $root . '/Configuration/RequestMiddlewares.php')['backend']);
    }
}
