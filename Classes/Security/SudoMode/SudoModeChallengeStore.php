<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Security\SudoMode;

use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;

/** Shared, bounded-lifetime storage; a successful DELETE is the atomic consumption operation. */
final readonly class SudoModeChallengeStore
{
    private const TABLE = 'tx_lexentraidentity_sudo_challenge';

    public function __construct(private ConnectionPool $pool) {}

    /** @param array<string, mixed> $payload */
    public function put(string $secret, string $binding, string $kind, array $payload, int $expires): void
    {
        $qb = $this->pool->getQueryBuilderForTable(self::TABLE);
        $qb->delete(self::TABLE)->where($qb->expr()->lte('expires', $qb->createNamedParameter(time(), Connection::PARAM_INT)))->executeStatement();
        $this->pool->getConnectionForTable(self::TABLE)->insert(self::TABLE, [
            'identifier' => hash('sha256', $secret), 'binding' => $binding, 'kind' => $kind,
            'payload' => json_encode($payload, JSON_THROW_ON_ERROR), 'expires' => $expires,
        ]);
    }

    /** @return array<string, mixed>|null */
    public function consume(string $secret, string $binding, string $kind, int $now): ?array
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/D', $secret)) {
            return null;
        }
        $id = hash('sha256', $secret);
        $qb = $this->pool->getQueryBuilderForTable(self::TABLE);
        $row = $qb->select('payload', 'expires')->from(self::TABLE)->where(
            $qb->expr()->eq('identifier', $qb->createNamedParameter($id)),
            $qb->expr()->eq('binding', $qb->createNamedParameter($binding)),
            $qb->expr()->eq('kind', $qb->createNamedParameter($kind))
        )->executeQuery()->fetchAssociative();
        if ($row === false || (int)$row['expires'] <= $now) {
            return null;
        }
        $delete = $this->pool->getQueryBuilderForTable(self::TABLE);
        $deleted = $delete->delete(self::TABLE)->where(
            $delete->expr()->eq('identifier', $delete->createNamedParameter($id)),
            $delete->expr()->eq('binding', $delete->createNamedParameter($binding)),
            $delete->expr()->eq('kind', $delete->createNamedParameter($kind)),
            $delete->expr()->gt('expires', $delete->createNamedParameter(time(), Connection::PARAM_INT))
        )->executeStatement();
        if ($deleted !== 1) {
            return null;
        }
        $payload = json_decode((string)$row['payload'], true, 16, JSON_THROW_ON_ERROR);
        return is_array($payload) ? $payload : null;
    }
}
