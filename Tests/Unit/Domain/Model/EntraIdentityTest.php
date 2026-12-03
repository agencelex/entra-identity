<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Tests\Unit\Domain\Model;

use Lex\Entra\Identity\Domain\Model\EntraIdentity;
use PHPUnit\Framework\TestCase;

final class EntraIdentityTest extends TestCase
{
    private const string TENANT_ID = '11111111-1111-4111-8111-111111111111';
    private const string OBJECT_ID = 'aaaaaaaa-aaaa-4aaa-8aaa-aaaaaaaaaaaa';

    public function testTryFromNormalizesCaseAndSurroundingSpace(): void
    {
        $identity = EntraIdentity::tryFrom('  ' . strtoupper(self::TENANT_ID) . ' ', "\n" . strtoupper(self::OBJECT_ID));

        self::assertNotNull($identity);
        self::assertSame(self::TENANT_ID, $identity->tenantId);
        self::assertSame(self::OBJECT_ID, $identity->objectId);
    }

    public function testTryFromRejectsAMissingOrMalformedPair(): void
    {
        self::assertNull(EntraIdentity::tryFrom(null, self::OBJECT_ID));
        self::assertNull(EntraIdentity::tryFrom(self::TENANT_ID, ''));
        self::assertNull(EntraIdentity::tryFrom('contoso.onmicrosoft.com', self::OBJECT_ID));
        self::assertNull(EntraIdentity::tryFrom(self::TENANT_ID, 'not-a-uuid'));
        self::assertNull(EntraIdentity::tryFrom(
            '11111111-1111-0111-8111-111111111111',
            self::OBJECT_ID
        ));
    }

    public function testIsSameComparesTheNormalizedPair(): void
    {
        $left = EntraIdentity::tryFrom(self::TENANT_ID, self::OBJECT_ID);
        $right = EntraIdentity::tryFrom(strtoupper(self::TENANT_ID), strtoupper(self::OBJECT_ID));
        $otherObject = EntraIdentity::tryFrom(self::TENANT_ID, 'bbbbbbbb-bbbb-4bbb-8bbb-bbbbbbbbbbbb');

        self::assertNotNull($left);
        self::assertNotNull($right);
        self::assertNotNull($otherObject);
        self::assertTrue($left->isSame($right));
        self::assertFalse($left->isSame($otherObject));
    }
}
