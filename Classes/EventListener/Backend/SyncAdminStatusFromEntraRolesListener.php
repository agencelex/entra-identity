<?php declare(strict_types=1);

namespace Lex\Entra\Identity\EventListener\Backend;

use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings;
use Lex\Entra\Identity\Event\Backend\RolesExtractedFromMicrosoftEntraEvent;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Http\ApplicationType;

#[AsEventListener(
    identifier: 'lex/entra-identity/backend-user-sync-admin-status',
)]
final class SyncAdminStatusFromEntraRolesListener implements LoggerAwareInterface
{
    use LoggerAwareTrait;

    public function __construct(
        protected readonly ExtensionSettings      $extensionSettings,
    ){}

    public function __invoke(RolesExtractedFromMicrosoftEntraEvent $event): void
    {
        if($event->getApplicationType() === ApplicationType::BACKEND) {
            $roles = $event->getRoles();
            $userRecord = $event->getUserRecord();

            $directorySyncSettings = $this->extensionSettings->getDirectorySyncSettings();

            $adminRole = $directorySyncSettings->getAdminAppRole();
            $hasAdminRole = in_array($adminRole, $roles, true);

            if ($hasAdminRole) {
                $userRecord['admin'] = 1;
            } elseif ($directorySyncSettings->enforceAdminRole()) {
                // enforce=1 => revoke admin when role is missing
                $userRecord['admin'] = 0;
            }
            // enforce=0 => do not touch admin when role missing.
            // Protected (break-glass) accounts never lose admin: AppRolesSynchronizationService restores it after this event.

            $event->setUserRecord($userRecord);
        }
    }

}