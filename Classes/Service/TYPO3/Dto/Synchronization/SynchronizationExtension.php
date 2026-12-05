<?php declare(strict_types=1);
namespace Lex\Entra\Identity\Service\TYPO3\Dto\Synchronization;

use Lex\Entra\Identity\Service\TYPO3\Dto\MicrosoftEntra\DirectoryUser;

/**
 * Synchronous extension point; implementations must not fetch another snapshot.
 *
 * Protected accounts: $managedUsers is NOT filtered. It may contain protected local accounts
 * (break-glass accounts configured in protectedUserUids / protectedUsernames, and any _cli_ account)
 * that are linked to a Microsoft Entra identity. Implementations must never disable, delete,
 * lock out, demote (admin flag) or remove backend groups from such an account, and must not
 * terminate its sessions. Check every record with DirectorySyncSettings::isProtectedAccount()
 * (or ApplicationUserSynchronizationService::isLocalUserProtected()) before acting on it,
 * and report a warning in SyncResult instead of applying the change.
 */
interface SynchronizationExtension
{
    /**
     * @param array<string, DirectoryUser> $remoteUsers Complete snapshot of users assigned to the application, keyed by object id.
     * @param list<array<string, mixed>> $managedUsers Linked local backend users, protected accounts included. See the interface note.
     */
    public function afterCompleteSnapshot(array $remoteUsers, array $managedUsers, SyncOptions $options, SyncResult $result): void;
    public function afterUnavailableSnapshot(SyncOptions $options, SyncResult $result): void;
}
