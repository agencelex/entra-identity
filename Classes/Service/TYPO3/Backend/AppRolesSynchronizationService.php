<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\TYPO3\Backend;

use Doctrine\DBAL\Exception;
use Lex\Entra\Identity\Configuration\Backend\DirectorySyncSettings;
use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings;
use Lex\Entra\Identity\Domain\Repository\Backend\RoleGroupMapRepository;
use Lex\Entra\Identity\Event\Backend\RolesExtractedFromMicrosoftEntraEvent;
use Lex\Entra\Identity\Service\MicrosoftEntra\EntraRolesExtractor;
use Lex\Entra\Identity\Service\TYPO3\AbstractTypo3Service;
use Lex\Entra\Identity\Service\TYPO3\Dto\MicrosoftEntra\AbstractAzureUser;
use Lex\Entra\Identity\Utility\Ability as Ability;
use Psr\EventDispatcher\EventDispatcherInterface;
use TYPO3\CMS\Core\Http\ApplicationType;

class AppRolesSynchronizationService extends AbstractTypo3Service
{
    use Ability\CanManipulateCsvFormat;

    protected DirectorySyncSettings $directorySyncSettings;

    public function __construct(
        protected readonly ExtensionSettings $extensionSettings,
        protected readonly RoleGroupMapRepository $mapRepository,
        protected readonly EventDispatcherInterface $eventDispatcher,
        protected readonly EntraRolesExtractor $rolesExtractor,
    ) {
        $this->directorySyncSettings = $this->extensionSettings->getDirectorySyncSettings();
    }

    /**
     * Replace managed backend groups from live AppRole mappings.
     * Access is decided by AppRoleAccessService. This method does not accept or refuse the account.
     *
     * @param AbstractAzureUser $remoteUser You can keep AzureResourceOwner type-hint in your own class. Not used here.
     * @param array<string,mixed> $userRecord TYPO3 be_users record (by ref)
     * @throws Exception
     */
    public function sync(AbstractAzureUser $remoteUser, array &$userRecord): void
    {
        $roles = $this->extractRoles($remoteUser->roles);

        $event = new RolesExtractedFromMicrosoftEntraEvent(
            $roles,
            $userRecord,
            $remoteUser,
            ApplicationType::BACKEND
        );

        $this->eventDispatcher->dispatch($event);

        $userRecord = $event->getUserRecord();

        $this->syncRoles($roles, $userRecord);
    }

    /**
     * Used both by interactive login and by the app-only directory synchronization task.
     * Unknown AppRoles are ignored. Only live mapping rows contribute a group.
     *
     * @param string[] $roles
     * @param array<string,mixed> $userRecord
     * @throws Exception
     */
    public function syncRoles(array $roles, array &$userRecord): void
    {
        // Public entry point: apply the same prefix filter as sync().
        $roles = $this->extractRoles($roles);

        $mappedGroups = $this->mapRepository->findBeGroupUidsForRoles($roles);
        $existing = $this->parseIntCsv((string)($userRecord['usergroup'] ?? ''));
        $managedSet = $this->mapRepository->findAllManagedBeGroupUids();
        $localGroups = array_values(array_diff($existing, $managedSet));

        $finalGroups = array_values(array_unique(array_merge($localGroups, $mappedGroups)));
        sort($finalGroups);

        $userRecord['usergroup'] = $this->intToCsv($finalGroups);
    }

    /**
     * @return string[]
     */
    protected function extractRoles(mixed $roles): array
    {
        return $this->rolesExtractor->extractRoles($roles, $this->directorySyncSettings->getAppRolePrefix());
    }
}
