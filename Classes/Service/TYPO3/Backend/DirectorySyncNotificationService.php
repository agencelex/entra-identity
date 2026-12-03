<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\TYPO3\Backend;

use Lex\Entra\Identity\Configuration\Backend\DirectorySyncSettings;
use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings;
use Lex\Entra\Identity\Domain\Repository\Backend\DirectorySyncUserRepository;
use Lex\Entra\Identity\Service\TYPO3\Dto\Synchronization\SyncResult;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mime\Address;
use TYPO3\CMS\Core\Mail\MailerInterface;
use TYPO3\CMS\Core\Mail\MailMessage;

final readonly class DirectorySyncNotificationService
{
    private DirectorySyncSettings $directorySyncSettings
    ;
    public function __construct(
        private ExtensionSettings $extensionSettings,
        private DirectorySyncUserRepository $userRepository,
        private MailerInterface $mailer,
        private LoggerInterface $logger,
    ) {
        $this->directorySyncSettings = $this->extensionSettings->getDirectorySyncSettings();
    }

    public function notifyIfNeeded(SyncResult $result, bool $force = false): void
    {
        if (!$force && !$this->directorySyncSettings->notifyOnEveryRun() && !$result->hasIssues() && $result->disabled === 0) {
            return;
        }

        $recipients = $this->directorySyncSettings->getNotificationRecipients();
        if ($this->directorySyncSettings->notifyBackendAdministrators()) {
            $recipients = array_merge($recipients, $this->userRepository->findBackendAdministratorEmails());
        }
        $recipients = array_values(array_unique($recipients));
        if ($recipients === []) {
            $this->logger->warning('Microsoft Entra directory synchronization notification skipped: no recipient configured.');
            return;
        }

        $fromAddress = trim((string)($GLOBALS['TYPO3_CONF_VARS']['MAIL']['defaultMailFromAddress'] ?? ''));
        $fromName = trim((string)($GLOBALS['TYPO3_CONF_VARS']['MAIL']['defaultMailFromName'] ?? 'TYPO3'));
        if (filter_var($fromAddress, FILTER_VALIDATE_EMAIL) === false) {
            $this->logger->warning('Microsoft Entra directory synchronization notification skipped: invalid MAIL.defaultMailFromAddress.');
            return;
        }

        $message = (new MailMessage())
            ->from(new Address($fromAddress, $fromName))
            ->to(...$recipients)
            ->subject(sprintf('[TYPO3][Microsoft Entra] Synchronisation %s', strtoupper($result->status)))
            ->text($this->buildText($result));

        $this->mailer->send($message);
    }

    private function buildText(SyncResult $result): string
    {
        $lines = [
            'Rapport de synchronisation Microsoft Entra -> TYPO3',
            '',
            'Statut : ' . $result->status,
            'Mode : ' . ($result->dryRun ? 'AUDIT / aucune modification' : 'APPLICATION'),
            'Utilisateurs Entra affectés : ' . $result->remoteUsers,
            'Comptes TYPO3 gérés : ' . $result->managedLocalUsers,
            'Créés : ' . $result->created,
            'Mis à jour : ' . $result->updated,
            'Liés à un compte existant : ' . $result->linked,
            'Désactivés : ' . $result->disabled,
            'Réactivés : ' . $result->reactivated,
            'Ignorés : ' . $result->skipped,
        ];

        if ($result->disableStageBlocked) {
            $lines[] = 'ATTENTION : la phase de désactivation a été bloquée par les garde-fous.';
        }
        if ($result->warnings !== []) {
            $lines[] = '';
            $lines[] = 'Avertissements :';
            foreach ($result->warnings as $warning) {
                $lines[] = '- ' . $warning;
            }
        }
        if ($result->errors !== []) {
            $lines[] = '';
            $lines[] = 'Erreurs :';
            foreach ($result->errors as $error) {
                $lines[] = '- ' . $error;
            }
        }
        if ($result->disabledUsers !== []) {
            $lines[] = '';
            $lines[] = 'Comptes désactivés :';
            foreach ($result->disabledUsers as $user) {
                $lines[] = '- ' . $user;
            }
        }
        if ($result->skippedUsers !== []) {
            $lines[] = '';
            $lines[] = 'Comptes nécessitant un audit manuel :';
            foreach ($result->skippedUsers as $user) {
                $lines[] = '- ' . $user;
            }
        }
        return implode("\n", $lines) . "\n";
    }
}
