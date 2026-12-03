<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\TYPO3\Dto\Synchronization;

final readonly class SyncOptions
{
    public function __construct(
        public bool $applyChanges,
        public bool $allowDisableMissing,
        public bool $allowDisableUnlinked,
        public bool $forceNotification,
        public ?ExtensionOptions $extensionOptions = null,
    ) {}
}
