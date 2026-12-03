<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Domain\Repository\Backend;

use Doctrine\DBAL\ParameterType;
use Lex\Entra\Identity\Configuration\Backend\DirectorySyncSettings;
use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings;
use Lex\Entra\Identity\Domain\Model\EntraIdentity;
use Lex\Entra\Identity\Service\TYPO3\Dto\MicrosoftEntra\DirectoryUser;
use TYPO3\CMS\Core\Crypto\PasswordHashing\PasswordHashFactory;
use TYPO3\CMS\Core\Database\Connection;
use TYPO3\CMS\Core\Database\ConnectionPool;

final readonly class DirectorySyncUserRepository
{
    private const string TABLE = 'be_users';
    public const string LINKED_AT = 'tx_lex_entra_identity_linked_at';
    public const string LAST_SYNC_AT = 'tx_lex_entra_identity_last_sync_at';
    public const string LAST_SYNC_OK = 'tx_lex_entra_identity_last_sync_ok';
    public const string LAST_SYNC_MESSAGE = 'tx_lex_entra_identity_last_sync_message';
    public const string LAST_ROLES = 'tx_lex_entra_identity_last_roles';
    public const string LAST_SEEN_AT = 'tx_lex_entra_identity_last_seen_at';
    public const string DISABLED_REASON = 'tx_lex_entra_identity_disabled_reason';

    private DirectorySyncSettings $directorySyncSettings;

    public function __construct(
        private ConnectionPool $connectionPool,
        private PasswordHashFactory $passwordHashFactory,
        ExtensionSettings $extensionSettings,
    ) {
        $this->directorySyncSettings = $extensionSettings->getDirectorySyncSettings();
    }

    /**
     * Resolve a backend user by the Entra pair. Username and email are not account keys.
     *
     * @return array<string,mixed>|null
     */
    public function findByEntraIdentity(string $tenantId, string $objectId): ?array
    {
        $identity = EntraIdentity::tryFrom($tenantId, $objectId);
        if ($identity === null) {
            return null;
        }

        $identityQuery = $this->connectionPool->getQueryBuilderForTable(UserRepository::IDENTITY_TABLE);
        $identityQuery->getRestrictions()->removeAll();
        $backendUserUid = $identityQuery->select(UserRepository::IDENTITY_BE_USER)
            ->from(UserRepository::IDENTITY_TABLE)
            ->where(
                $identityQuery->expr()->eq(UserRepository::IDENTITY_TENANT_ID, $identityQuery->createNamedParameter($identity->tenantId)),
                $identityQuery->expr()->eq(UserRepository::IDENTITY_OBJECT_ID, $identityQuery->createNamedParameter($identity->objectId))
            )
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchOne();
        if ($backendUserUid === false) {
            return null;
        }

        $qb = $this->queryBuilder();
        $row = $qb->select('*')->from(self::TABLE)
            ->where(
                $qb->expr()->eq('uid', $qb->createNamedParameter((int)$backendUserUid, ParameterType::INTEGER)),
                $qb->expr()->eq('deleted', 0)
            )
            ->setMaxResults(1)
            ->executeQuery()
            ->fetchAssociative();

        return $row === false ? null : $row;
    }

    /** @return array<int, array<string,mixed>> */
    public function findAllManagedUsers(): array
    {
        $linkedUids = $this->findLinkedBackendUserUids();
        if ($linkedUids === []) {
            return [];
        }

        $qb = $this->queryBuilder();
        return $qb->select('*')->from(self::TABLE)
            ->where(
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->in('uid', $qb->createNamedParameter($linkedUids, Connection::PARAM_INT_ARRAY))
            )
            ->executeQuery()->fetchAllAssociative();
    }

    /** @return array<int, array<string,mixed>> */
    public function findAllUnlinkedUsers(): array
    {
        $qb = $this->queryBuilder();
        $qb->select('*')->from(self::TABLE)
            ->where($qb->expr()->eq('deleted', 0));
        $linkedUids = $this->findLinkedBackendUserUids();
        if ($linkedUids !== []) {
            $qb->andWhere($qb->expr()->notIn('uid', $qb->createNamedParameter($linkedUids, Connection::PARAM_INT_ARRAY)));
        }

        return $qb->executeQuery()->fetchAllAssociative();
    }

    /** @return string[] */
    public function findBackendAdministratorEmails(): array
    {
        $qb = $this->queryBuilder();
        $rows = $qb->select('email')->from(self::TABLE)
            ->where(
                $qb->expr()->eq('admin', 1),
                $qb->expr()->eq('disable', 0),
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->neq('email', $qb->createNamedParameter(''))
            )
            ->executeQuery()->fetchFirstColumn();

        return array_values(array_unique(array_filter(array_map(
            static fn(mixed $email): string => strtolower(trim((string)$email)),
            $rows
        ), static fn(string $email): bool => filter_var($email, FILTER_VALIDATE_EMAIL) !== false)));
    }

    /** @param array<string,mixed> $record */
    public function insert(array $record): int
    {
        $connection = $this->connectionPool->getConnectionForTable(self::TABLE);
        $connection->insert(self::TABLE, $this->filterWritableFields($record));
        return (int)$connection->lastInsertId();
    }

    /** @param array<string,mixed> $record */
    public function update(int $uid, array $record): void
    {
        $record = $this->filterWritableFields($record);
        unset($record['uid'], $record['pid'], $record['crdate'], $record['deleted']);
        $this->connectionPool->getConnectionForTable(self::TABLE)->update(
            self::TABLE,
            $record,
            ['uid' => $uid],
            ['uid' => ParameterType::INTEGER]
        );
    }

    /** @return array<string,mixed> */
    public function createBasicRecord(DirectoryUser $remoteUser): array
    {
        $hash = $this->passwordHashFactory
            ->getDefaultHashInstance('BE')
            ->getHashedPassword(bin2hex(random_bytes(32)));

        $username = $remoteUser->userPrincipalName !== ''
            ? $remoteUser->userPrincipalName
            : 'entra_' . substr(str_replace('-', '', $remoteUser->id), 0, 20);

        return [
            'pid' => 0,
            'username' => $username,
            'password' => $hash,
            'admin' => 0,
            'usergroup' => '',
            'disable' => 0,
            'starttime' => 0,
            'endtime' => 0,
            'email' => $remoteUser->email,
            'realName' => $remoteUser->displayName,
            'lang' => $this->directorySyncSettings->getDefaultUserLanguage(),
            'options' => 3,
            'crdate' => time(),
            'tstamp' => time(),
            self::LINKED_AT => time(),
            self::LAST_SEEN_AT => time(),
            self::DISABLED_REASON => '',
        ];
    }

    public function isProtected(array $record): bool
    {
        return $this->directorySyncSettings->isProtectedAccount(
            (int)($record['uid'] ?? 0),
            (string)($record['username'] ?? '')
        );
    }

    /** @param array<string,mixed> $record @return array<string,mixed> */
    private function filterWritableFields(array $record): array
    {
        $allowed = [
            'pid', 'uid', 'username', 'password', 'admin', 'usergroup', 'disable', 'starttime', 'endtime',
            'email', 'realName', 'lang', 'options', 'crdate', 'tstamp', 'avatar',
            self::LINKED_AT, self::LAST_SYNC_AT, self::LAST_SYNC_OK,
            self::LAST_SYNC_MESSAGE, self::LAST_ROLES, self::LAST_SEEN_AT, self::DISABLED_REASON,
        ];
        return array_intersect_key($record, array_flip($allowed));
    }

    /** @return list<int> */
    private function findLinkedBackendUserUids(): array
    {
        $qb = $this->connectionPool->getQueryBuilderForTable(UserRepository::IDENTITY_TABLE);
        $qb->getRestrictions()->removeAll();
        $uids = $qb->select(UserRepository::IDENTITY_BE_USER)
            ->from(UserRepository::IDENTITY_TABLE)
            ->executeQuery()
            ->fetchFirstColumn();

        return array_values(array_unique(array_map(static fn(mixed $uid): int => (int)$uid, $uids)));
    }

    private function queryBuilder(): \TYPO3\CMS\Core\Database\Query\QueryBuilder
    {
        $qb = $this->connectionPool->getQueryBuilderForTable(self::TABLE);
        $qb->getRestrictions()->removeAll();
        return $qb;
    }
}
