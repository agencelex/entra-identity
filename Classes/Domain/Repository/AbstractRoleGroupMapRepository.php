<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Domain\Repository;

use Doctrine\DBAL\Exception;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;

abstract readonly class AbstractRoleGroupMapRepository
{
    protected const string TABLE_NAME = '';

    protected const string TABLE_GROUP_NAME = '';

    public function __construct(
        private ConnectionPool $connectionPool
    ) {}

    /**
     * Group uids granted by live mapping rows for the given AppRoles.
     * A deleted or disabled row does not grant its group.
     *
     * @param string[] $roles
     * @return int[] be_groups.uid mapped from roles
     * @throws Exception
     */
    public function findBeGroupUidsForRoles(array $roles): array
    {
        if ($roles === []) {
            return [];
        }

        $queryBuilder = $this->getQueryBuilder();
        $rows = $queryBuilder
            ->select(static::TABLE_GROUP_NAME)
            ->from(static::TABLE_NAME)
            ->where(...$this->liveMappingConstraints($queryBuilder, $roles))
            ->executeQuery()
            ->fetchFirstColumn();

        return $this->positiveUniqueInts($rows);
    }

    /**
     * AppRole values that have at least one live mapping row.
     * Deleted and disabled rows are ignored.
     *
     * @param string[] $roles
     * @return string[]
     * @throws Exception
     */
    public function findActiveRoleValues(array $roles): array
    {
        if ($roles === []) {
            return [];
        }

        $queryBuilder = $this->getQueryBuilder();
        $rows = $queryBuilder
            ->select('role_value')
            ->from(static::TABLE_NAME)
            ->where(...$this->liveMappingConstraints($queryBuilder, $roles))
            ->executeQuery()
            ->fetchFirstColumn();

        $values = [];
        foreach ($rows as $value) {
            $role = trim((string)$value);
            if ($role !== '') {
                $values[] = $role;
            }
        }

        return array_values(array_unique($values));
    }

    /**
     * Group uids this integration is allowed to remove.
     * Disabled mappings stay in the set so their groups are withdrawn.
     * Deleted rows are ignored.
     *
     * @return int[]
     * @throws Exception
     */
    public function findAllManagedBeGroupUids(): array
    {
        $queryBuilder = $this->getQueryBuilder();
        $rows = $queryBuilder
            ->select(static::TABLE_GROUP_NAME)
            ->from(static::TABLE_NAME)
            ->where(
                $queryBuilder->expr()->eq('deleted', 0),
                $queryBuilder->expr()->gt(static::TABLE_GROUP_NAME, 0),
            )
            ->executeQuery()
            ->fetchFirstColumn();

        return $this->positiveUniqueInts($rows);
    }

    /**
     * Restrictions are removed so a disabled row can still be part of the managed set.
     * Each query adds the deleted and hidden conditions it needs.
     */
    protected function getQueryBuilder(): QueryBuilder
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable(static::TABLE_NAME);
        $queryBuilder->getRestrictions()->removeAll();

        return $queryBuilder;
    }

    /**
     * @param string[] $roles
     * @return string[]
     */
    private function liveMappingConstraints(QueryBuilder $queryBuilder, array $roles): array
    {
        return [
            $queryBuilder->expr()->in(
                'role_value',
                $queryBuilder->createNamedParameter($roles, Connection::PARAM_STR_ARRAY)
            ),
            $queryBuilder->expr()->eq('deleted', 0),
            $queryBuilder->expr()->eq('hidden', 0),
            $queryBuilder->expr()->gt(static::TABLE_GROUP_NAME, 0),
        ];
    }

    /**
     * @param list<mixed> $values
     * @return int[]
     */
    private function positiveUniqueInts(array $values): array
    {
        $uids = [];
        foreach ($values as $value) {
            $uid = (int)$value;
            if ($uid > 0) {
                $uids[] = $uid;
            }
        }

        return array_values(array_unique($uids));
    }
}