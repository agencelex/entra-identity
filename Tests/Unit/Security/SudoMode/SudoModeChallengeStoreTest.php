<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Tests\Unit\Security\SudoMode;

use Doctrine\DBAL\Result;
use Lex\Entra\Identity\Security\SudoMode\SudoModeChallengeStore;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Expression\ExpressionBuilder;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;

#[AllowMockObjectsWithoutExpectations]
final class SudoModeChallengeStoreTest extends TestCase
{
    public function testOnlyWinnerOfAtomicDeleteCanConsumeProof(): void
    {
        $now = time();
        $row = $this->createMock(Result::class);
        // Simulate two workers that both read the same proof before either DELETE.
        $row->method('fetchAssociative')->willReturn(['payload' => '{"claim":"claim"}', 'expires' => $now + 60]);
        $read = $this->createMock(QueryBuilder::class);
        $delete = $this->createMock(QueryBuilder::class);
        $expr = $this->createMock(ExpressionBuilder::class);
        $expr->method('eq')->willReturn('condition');
        $expr->method('gt')->willReturn('expiry');
        foreach ([$read, $delete] as $qb) {
            $qb->method('expr')->willReturn($expr);
            $qb->method('createNamedParameter')->willReturn(':param');
            $qb->method('where')->willReturnSelf();
        }
        $read->method('select')->willReturnSelf();
        $read->method('from')->willReturnSelf();
        $read->method('executeQuery')->willReturn($row);
        $delete->method('delete')->willReturnSelf();
        $delete->expects(self::exactly(2))->method('executeStatement')->willReturnOnConsecutiveCalls(1, 0);
        $pool = $this->createMock(ConnectionPool::class);
        $pool->expects(self::exactly(4))->method('getQueryBuilderForTable')->willReturnOnConsecutiveCalls($read, $delete, $read, $delete);
        $store = new SudoModeChallengeStore($pool);
        $secret = str_repeat('a', 64);
        self::assertSame(['claim' => 'claim'], $store->consume($secret, 'binding', 'proof', $now));
        self::assertNull($store->consume($secret, 'binding', 'proof', $now));
    }

    public function testMalformedSecretNeverQueriesDatabase(): void
    {
        $pool = $this->createMock(ConnectionPool::class);
        $pool->expects(self::never())->method('getQueryBuilderForTable');
        self::assertNull((new SudoModeChallengeStore($pool))->consume('bad', 'binding', 'proof', time()));
    }
}
