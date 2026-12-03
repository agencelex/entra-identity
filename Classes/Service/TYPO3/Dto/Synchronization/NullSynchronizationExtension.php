<?php declare(strict_types=1);
namespace Lex\Entra\Identity\Service\TYPO3\Dto\Synchronization;

final class NullSynchronizationExtension implements SynchronizationExtension
{
    public function afterCompleteSnapshot(array $remoteUsers, array $managedUsers, SyncOptions $options, SyncResult $result): void {}
    public function afterUnavailableSnapshot(SyncOptions $options, SyncResult $result): void {}
}
