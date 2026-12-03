<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Domain\Repository\Backend;

use JsonException;
use Lex\Entra\Identity\Service\TYPO3\Dto\Synchronization\SyncResult;
use TYPO3\CMS\Core\Database\ConnectionPool;

final readonly class DirectorySyncRunRepository
{
    private const string TABLE = 'tx_lexentraidentity_be_sync_run';

    public function __construct(private ConnectionPool $connectionPool) {}

    /** @throws JsonException */
    public function persist(SyncResult $result): void
    {
        $now = time();
        $this->connectionPool->getConnectionForTable(self::TABLE)->insert(self::TABLE, [
            'pid' => 0,
            'crdate' => $now,
            'tstamp' => $now,
            'status' => $result->status,
            'dry_run' => (int)$result->dryRun,
            'remote_users' => $result->remoteUsers,
            'managed_local_users' => $result->managedLocalUsers,
            'created_users' => $result->created,
            'updated_users' => $result->updated,
            'linked_users' => $result->linked,
            'disabled_users' => $result->disabled,
            'reactivated_users' => $result->reactivated,
            'skipped_users' => $result->skipped,
            'details_json' => json_encode($result->toArray(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
        ]);
    }
}
