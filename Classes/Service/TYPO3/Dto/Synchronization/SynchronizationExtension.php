<?php declare(strict_types=1);
namespace Lex\Entra\Identity\Service\TYPO3\Dto\Synchronization;

/** Synchronous extension point; implementations must not fetch another snapshot. */
interface SynchronizationExtension
{
    public function afterCompleteSnapshot(array $remoteUsers, array $managedUsers, SyncOptions $options, SyncResult $result): void;
    public function afterUnavailableSnapshot(SyncOptions $options, SyncResult $result): void;
}
