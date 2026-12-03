<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Domain\Repository\Backend;

use Doctrine\DBAL\Exception;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\DBAL\ParameterType;
use InvalidArgumentException;
use Lex\Entra\Identity\Domain\Model\EntraIdentity;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\Query\Expression\CompositeExpression;
use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Core\Database\Query\Restriction\DefaultRestrictionContainer;
use TYPO3\CMS\Core\Database\Query\Restriction\DeletedRestriction;
use TYPO3\CMS\Core\Database\Query\Restriction\QueryRestrictionContainerInterface;
use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

#[Autoconfigure(public: true)]
class UserRepository
{
    public const string TABLE_NAME = 'be_users';
    public const string AVATAR_COLUMN_NAME = 'avatar';
    public const string IDENTIFIER_COLUMN_NAME = 'tx_lex_entra_identity_identifier';
    public const string IDENTITY_TABLE = 'tx_lexentraidentity_be_identity';
    public const string IDENTITY_BE_USER = 'be_user';
    public const string IDENTITY_TENANT_ID = 'tenant_id';
    public const string IDENTITY_OBJECT_ID = 'object_id';
    public const string LINKED_AT_COLUMN_NAME = 'tx_lex_entra_identity_linked_at';
    public const string LAST_SYNC_AT_COLUMN_NAME = 'tx_lex_entra_identity_last_sync_at';
    public const string LAST_SYNC_OK_COLUMN_NAME = 'tx_lex_entra_identity_last_sync_ok';
    public const string LAST_SYNC_MESSAGE_COLUMN_NAME = 'tx_lex_entra_identity_last_sync_message';
    public const string LAST_ROLES_COLUMN_NAME = 'tx_lex_entra_identity_last_roles';
    public const string LAST_SEEN_AT_COLUMN_NAME = 'tx_lex_entra_identity_last_seen_at';
    public const string DISABLED_REASON_COLUMN_NAME = 'tx_lex_entra_identity_disabled_reason';

    public function __construct(
        protected readonly Context $context,
        protected readonly ConnectionPool $connectionPool,
        protected readonly DataHandler $dataHandler,
    )
    {}

    public function find(int $uid, bool $removeCurrentRestrictions = true, ?QueryRestrictionContainerInterface $restrictionContainer = null, CompositeExpression|string|null $additionalWhereExpression = null): ?array
    {
        $result = null;

        $qb = $this->getQueryBuilder($removeCurrentRestrictions, $restrictionContainer);

        try {
            $result = $qb->select('*')
                ->from(self::TABLE_NAME)
                ->where(
                    $qb->expr()->eq(
                        'uid',
                        $qb->createNamedParameter($uid, ParameterType::INTEGER)
                    ),
                    $additionalWhereExpression
                )->executeQuery()
                ->fetchAssociative();
        } catch (Exception) {
            // @todo: Log any exception about fetching the backend user
        }

        return empty($result) ? null : $result;
    }

    public function findByEntraIdentifierExcludingDeleted(string $tenantId, string $objectId): ?array
    {
        $restrictionContainer = GeneralUtility::makeInstance(DefaultRestrictionContainer::class)
            ->removeAll()
            ->add(GeneralUtility::makeInstance(DeletedRestriction::class));

        return $this->findByEntraIdentity($tenantId, $objectId, true, $restrictionContainer);
    }

    public function findByEntraIdentity(string $tenantId, string $objectId, bool $removeCurrentRestrictions = true, ?QueryRestrictionContainerInterface $restrictionContainer = null, CompositeExpression|string|null $additionalWhereExpression = null): ?array
    {
        $identity = EntraIdentity::tryFrom($tenantId, $objectId);
        if ($identity === null) {
            return null;
        }

        $stored = $this->findIdentityRowByPair($identity);
        if ($stored === null) {
            return null;
        }

        $user = $this->find((int)$stored[self::IDENTITY_BE_USER], $removeCurrentRestrictions, $restrictionContainer, $additionalWhereExpression);
        if ($user === null) {
            return null;
        }

        return $this->attachIdentity($user, $identity);
    }

    /** @return array{be_user:int, tenant_id:string, object_id:string}|null */
    public function findIdentityByBackendUser(int $backendUserUid): ?array
    {
        if ($backendUserUid <= 0) {
            return null;
        }

        $qb = $this->connectionPool->getQueryBuilderForTable(self::IDENTITY_TABLE);
        $qb->getRestrictions()->removeAll();
        try {
            $row = $qb->select(self::IDENTITY_BE_USER, self::IDENTITY_TENANT_ID, self::IDENTITY_OBJECT_ID)
                ->from(self::IDENTITY_TABLE)
                ->where($qb->expr()->eq(
                    self::IDENTITY_BE_USER,
                    $qb->createNamedParameter($backendUserUid, ParameterType::INTEGER)
                ))
                ->setMaxResults(1)
                ->executeQuery()
                ->fetchAssociative();
        } catch (Exception) {
            return null;
        }

        if ($row === false) {
            return null;
        }

        $identity = EntraIdentity::tryFrom(
            (string)($row[self::IDENTITY_TENANT_ID] ?? ''),
            (string)($row[self::IDENTITY_OBJECT_ID] ?? '')
        );
        if ($identity === null) {
            return null;
        }

        return [
            self::IDENTITY_BE_USER => (int)$row[self::IDENTITY_BE_USER],
            self::IDENTITY_TENANT_ID => $identity->tenantId,
            self::IDENTITY_OBJECT_ID => $identity->objectId,
        ];
    }

    public function linkIdentity(int $backendUserUid, string $tenantId, string $objectId, bool $replaceOwnLink = false): void
    {
        $identity = EntraIdentity::tryFrom($tenantId, $objectId);
        if ($backendUserUid <= 0 || $identity === null) {
            throw new InvalidArgumentException('Entra identity to persist must contain a tenant id and an object id.', 1771608987);
        }

        $byUser = $this->findIdentityByBackendUser($backendUserUid);
        $byPair = $this->findIdentityRowByPair($identity);
        if ($byPair !== null && (int)$byPair[self::IDENTITY_BE_USER] !== $backendUserUid) {
            throw new RuntimeException(
                'Entra identity ' . $identity->tenantId . ' / ' . $identity->objectId . ' is already linked to another backend user.',
                1772611002
            );
        }
        if ($byUser !== null && ($byUser[self::IDENTITY_TENANT_ID] !== $identity->tenantId || $byUser[self::IDENTITY_OBJECT_ID] !== $identity->objectId) && !$replaceOwnLink) {
            throw new RuntimeException(
                sprintf(
                    'Refused to replace Entra identifier %s/%s with %s/%s on local account uid=%d.',
                    $byUser[self::IDENTITY_TENANT_ID],
                    $byUser[self::IDENTITY_OBJECT_ID],
                    $identity->tenantId,
                    $identity->objectId,
                    $backendUserUid
                ),
                1772611001
            );
        }
        if ($byUser !== null && $byUser[self::IDENTITY_TENANT_ID] === $identity->tenantId && $byUser[self::IDENTITY_OBJECT_ID] === $identity->objectId) {
            return;
        }

        $connection = $this->connectionPool->getConnectionForTable(self::IDENTITY_TABLE);
        $now = time();
        try {
            if ($byUser !== null) {
                $connection->update(
                    self::IDENTITY_TABLE,
                    [
                        self::IDENTITY_TENANT_ID => $identity->tenantId,
                        self::IDENTITY_OBJECT_ID => $identity->objectId,
                        'tstamp' => $now,
                    ],
                    [self::IDENTITY_BE_USER => $backendUserUid],
                    [self::IDENTITY_BE_USER => ParameterType::INTEGER]
                );
                return;
            }

            $connection->insert(self::IDENTITY_TABLE, [
                'pid' => 0,
                'tstamp' => $now,
                'crdate' => $now,
                self::IDENTITY_BE_USER => $backendUserUid,
                self::IDENTITY_TENANT_ID => $identity->tenantId,
                self::IDENTITY_OBJECT_ID => $identity->objectId,
            ]);
        } catch (UniqueConstraintViolationException) {
            throw new RuntimeException(
                'Entra identity ' . $identity->tenantId . ' / ' . $identity->objectId . ' is already linked to another backend user.',
                1772611002
            );
        }
    }

    public function unlinkIdentity(int $backendUserUid): void
    {
        if ($backendUserUid <= 0) {
            return;
        }

        $this->connectionPool->getConnectionForTable(self::IDENTITY_TABLE)->delete(
            self::IDENTITY_TABLE,
            [self::IDENTITY_BE_USER => $backendUserUid],
            [self::IDENTITY_BE_USER => ParameterType::INTEGER]
        );
    }

    public function findAllByUsernameOrEmail(?string $username, ?string $email, bool $removeCurrentRestrictions = true, ?QueryRestrictionContainerInterface $restrictionContainer = null, CompositeExpression|string|null $additionalWhereExpression = null): array
    {

        if(empty($username) && empty($email)) {
            return [];
        }

        $qb = $this->getQueryBuilder($removeCurrentRestrictions, $restrictionContainer);

        $or = [];

        if ($username) {
            $or[] = $qb->expr()->eq(
                'username',
                $qb->createNamedParameter($username)
            );
        }

        if ($email) {
            $or[] = $qb->expr()->eq(
                'email',
                $qb->createNamedParameter($email)
            );
        }

        $result = [];

        try {
            $result = $qb->select('*')
                ->from(self::TABLE_NAME)
                ->where(
                    $qb->expr()->or(...$or),
                    $additionalWhereExpression
                )->executeQuery()
                ->fetchAllAssociative();
        } catch (Exception) {
            // @todo: Log any exception about fetching the backend user
        }

        return $result;
    }

    public function findAllByUsernameOrEmailExcludingDeleted(?string $username, ?string $email): array
    {
        $restrictionContainer = GeneralUtility::makeInstance(DefaultRestrictionContainer::class)
            ->removeAll()
            ->add(GeneralUtility::makeInstance(DeletedRestriction::class));

        return $this->findAllByUsernameOrEmail($username, $email, true, $restrictionContainer);
    }

    public function findAllManagedExcludingDeleted(): array {

        $restrictionContainer = GeneralUtility::makeInstance(DefaultRestrictionContainer::class)
            ->removeAll()
            ->add(GeneralUtility::makeInstance(DeletedRestriction::class));

        $qb = $this->getQueryBuilder(true, $restrictionContainer);
        $linkedUids = $this->findLinkedBackendUserUids();
        if ($linkedUids === []) {
            return [];
        }

        try {
            $rows = $qb->select('*')
                ->from(self::TABLE_NAME)
                ->where($qb->expr()->in(
                    'uid',
                    $qb->createNamedParameter($linkedUids, \TYPO3\CMS\Core\Database\Connection::PARAM_INT_ARRAY)
                ))
                ->executeQuery()
                ->fetchAllAssociative();
        } catch (Exception) {
            return [];
        }

        $identities = $this->findIdentitiesIndexedByBackendUser();
        $result = [];
        foreach ($rows as $row) {
            $identity = $identities[(int)$row['uid']] ?? null;
            if ($identity === null) {
                continue;
            }
            $result[] = $this->attachIdentity($row, $identity);
        }

        return $result;
    }

    public function findAllUnlinkedUsersExcludingDeleted(): array
    {
        $restrictionContainer = GeneralUtility::makeInstance(DefaultRestrictionContainer::class)
            ->removeAll()
            ->add(GeneralUtility::makeInstance(DeletedRestriction::class));

        $qb = $this->getQueryBuilder(true, $restrictionContainer);
        $linkedUids = $this->findLinkedBackendUserUids();
        if ($linkedUids !== []) {
            $qb->where($qb->expr()->notIn(
                'uid',
                $qb->createNamedParameter($linkedUids, \TYPO3\CMS\Core\Database\Connection::PARAM_INT_ARRAY)
            ));
        }

        return $qb->select('*')
            ->from(self::TABLE_NAME)
            ->executeQuery()
            ->fetchAllAssociative();
    }

    public function createUser(array $userRecord): int
    {
        $connection = $this->connectionPool->getConnectionForTable(self::TABLE_NAME);
        $connection->insert(self::TABLE_NAME, $this->filterWritableFields($userRecord));

        return (int)$connection->lastInsertId();
    }

    public function updateUser(array $userRecord): int
    {
        $userRecord = $this->filterWritableFields($userRecord);

        $qb = $this->getQueryBuilder();

        $qb->update(self::TABLE_NAME)
            ->where(
                $qb->expr()->eq(
                    'uid',
                    $qb->createNamedParameter($userRecord['uid'], ParameterType::INTEGER)
                )
            );

        foreach ($userRecord as $fieldName => $value) {
            $qb->set($fieldName, $value);
        }

        return $qb->executeStatement();
    }

    /** @param array<string,mixed> $record @return array<string,mixed> */
    private function filterWritableFields(array $record): array
    {
        $allowed = [
            'pid', 'uid', 'username', 'password', 'admin', 'usergroup', 'disable', 'starttime', 'endtime',
            'email', 'realName', 'lang', 'options', 'crdate', 'tstamp', 'avatar',
            self::IDENTIFIER_COLUMN_NAME, self::LINKED_AT_COLUMN_NAME, self::LAST_SYNC_AT_COLUMN_NAME, self::LAST_SYNC_OK_COLUMN_NAME,
            self::LAST_SYNC_MESSAGE_COLUMN_NAME, self::LAST_ROLES_COLUMN_NAME, self::LAST_SEEN_AT_COLUMN_NAME, self::DISABLED_REASON_COLUMN_NAME,
        ];
        return array_intersect_key($record, array_flip($allowed));
    }

    protected function getQueryBuilder(bool $removeCurrentRestrictions = true, ?QueryRestrictionContainerInterface $restrictionContainer = null): QueryBuilder
    {
        $qb = $this->connectionPool->getQueryBuilderForTable(self::TABLE_NAME);

        if ($removeCurrentRestrictions) {
            $qb->getRestrictions()
                ->removeAll();
        }
        if ($restrictionContainer) {
            $qb->setRestrictions($restrictionContainer);
        }

        return $qb;
    }

    /** @return array{be_user:int, tenant_id:string, object_id:string}|null */
    private function findIdentityRowByPair(EntraIdentity $identity): ?array
    {
        $qb = $this->connectionPool->getQueryBuilderForTable(self::IDENTITY_TABLE);
        $qb->getRestrictions()->removeAll();
        $row = $qb->select(self::IDENTITY_BE_USER, self::IDENTITY_TENANT_ID, self::IDENTITY_OBJECT_ID)
            ->from(self::IDENTITY_TABLE)
            ->where(
                $qb->expr()->eq(self::IDENTITY_TENANT_ID, $qb->createNamedParameter($identity->tenantId)),
                $qb->expr()->eq(self::IDENTITY_OBJECT_ID, $qb->createNamedParameter($identity->objectId))
            )
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchAssociative();

        if ($row === false) {
            return null;
        }

        return [
            self::IDENTITY_BE_USER => (int)$row[self::IDENTITY_BE_USER],
            self::IDENTITY_TENANT_ID => $identity->tenantId,
            self::IDENTITY_OBJECT_ID => $identity->objectId,
        ];
    }

    /** @return array<int, EntraIdentity> */
    private function findIdentitiesIndexedByBackendUser(): array
    {
        $qb = $this->connectionPool->getQueryBuilderForTable(self::IDENTITY_TABLE);
        $qb->getRestrictions()->removeAll();
        $rows = $qb->select(self::IDENTITY_BE_USER, self::IDENTITY_TENANT_ID, self::IDENTITY_OBJECT_ID)
            ->from(self::IDENTITY_TABLE)
            ->executeQuery()
            ->fetchAllAssociative();

        $indexed = [];
        foreach ($rows as $row) {
            $identity = EntraIdentity::tryFrom(
                (string)($row[self::IDENTITY_TENANT_ID] ?? ''),
                (string)($row[self::IDENTITY_OBJECT_ID] ?? '')
            );
            if ($identity === null) {
                continue;
            }
            $indexed[(int)$row[self::IDENTITY_BE_USER]] = $identity;
        }

        return $indexed;
    }

    /** @return list<int> */
    private function findLinkedBackendUserUids(): array
    {
        return array_keys($this->findIdentitiesIndexedByBackendUser());
    }

    /** @param array<string, mixed> $user @return array<string, mixed> */
    private function attachIdentity(array $user, EntraIdentity $identity): array
    {
        $user[self::IDENTITY_TENANT_ID] = $identity->tenantId;
        $user[self::IDENTITY_OBJECT_ID] = $identity->objectId;

        return $user;
    }
}