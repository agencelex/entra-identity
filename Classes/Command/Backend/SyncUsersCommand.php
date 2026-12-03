<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Command\Backend;

use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings;
use Lex\Entra\Identity\Service\TYPO3\Backend\ApplicationUserSynchronizationService;
use Lex\Entra\Identity\Service\TYPO3\Dto\Synchronization\SyncOptions;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Utility\StringUtility;

#[AsCommand(
    name: 'lex-entra-identity:sync-backend-users',
    description: 'Synchronize TYPO3 backend users with users assigned to the Microsoft Entra enterprise application.'
)]
class SyncUsersCommand extends Command
{
    public function __construct(
        private readonly ApplicationUserSynchronizationService $synchronizationService,
        private readonly ExtensionSettings                     $extensionSettings
    )
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $directorySyncSettings = $this->extensionSettings->getDirectorySyncSettings();

        $this
            ->addOption(
                'apply',
                null,
                InputOption::VALUE_NONE,
                'Apply changes. Without this option the command runs in audit mode.'
            )
            ->addOption(
                'disable-missing',
                null,
                InputOption::VALUE_NONE,
                'Allow disabling managed TYPO3 users no longer assigned to the Entra application. The extension setting must also allow it.'
            )
            ->addOption(
                'disable-unlinked',
                null,
                InputOption::VALUE_NONE,
                'Allow disabling unlinked local TYPO3 users that cannot be matched to an assigned Entra user. The extension setting and a protected break-glass account are also required.'
            )
            ->addOption(
                'notify',
                null,
                InputOption::VALUE_NONE,
                'Send the audit notification even when no issue or disabled account is detected.'
            );
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $result = $this->synchronizationService->synchronize(new SyncOptions(
            applyChanges: (bool)$input->getOption('apply'),
            allowDisableMissing: (bool)$input->getOption('disable-missing'),
            allowDisableUnlinked: (bool)$input->getOption('disable-unlinked'),
            forceNotification: (bool)$input->getOption('notify'),
        ));

        $io->title('Microsoft Entra -> TYPO3 backend user synchronization');
        $io->table(
            ['Metric', 'Value'],
            [
                ['Status', $result->status],
                ['Mode', $result->dryRun ? 'AUDIT' : 'APPLY'],
                ['Assigned Entra users', (string)$result->remoteUsers],
                ['Managed local users', (string)$result->managedLocalUsers],
                ['Created', (string)$result->created],
                ['Updated', (string)$result->updated],
                ['Linked', (string)$result->linked],
                ['Disabled', (string)$result->disabled],
                ['Reactivated', (string)$result->reactivated],
                ['Skipped', (string)$result->skipped],
            ]
        );

        foreach ($result->warnings as $warning) {
            $io->warning($warning);
        }
        foreach ($result->errors as $error) {
            $io->error($error);
        }

        return $result->errors === [] ? Command::SUCCESS : Command::FAILURE;
    }
}