<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\TYPO3\Backend;

use Doctrine\DBAL\Exception;
use Lex\Entra\Identity\Configuration\Backend\DirectorySyncSettings;
use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings;
use Lex\Entra\Identity\Domain\Repository\Backend\RoleGroupMapRepository;
use Lex\Entra\Identity\Service\MicrosoftEntra\EntraRolesExtractor;

/**
 * Decides whether a Microsoft Entra identity may log in or be provisioned.
 * Group replacement stays in AppRolesSynchronizationService.
 */
readonly class AppRoleAccessService
{
    protected DirectorySyncSettings $directorySyncSettings;

    public function __construct(
        protected ExtensionSettings $extensionSettings,
        protected RoleGroupMapRepository $mapRepository,
        protected EntraRolesExtractor $rolesExtractor,
    ) {
        $this->directorySyncSettings = $this->extensionSettings->getDirectorySyncSettings();
    }

    /**
     * A user is allowed when at least one prefix-matched AppRole has a live mapping,
     * or when the configured admin AppRole is present. An unknown extra AppRole does not refuse access.
     *
     * @param string|array<array-key, mixed>|null $roles Raw role claim or Graph assignment values.
     *        Any other type is treated as no roles.
     * @throws Exception
     */
    public function evaluate(mixed $roles): AppRoleAccessDecision
    {
        $extractedRoles = $this->rolesExtractor->extractRoles(
            $roles,
            $this->directorySyncSettings->getAppRolePrefix()
        );
        $validRoles = $this->mapRepository->findActiveRoleValues($extractedRoles);
        $adminRole = $this->directorySyncSettings->getAdminAppRole();
        $hasAdminRole = $adminRole !== '' && in_array($adminRole, $extractedRoles, true);

        return new AppRoleAccessDecision(
            granted: $validRoles !== [] || $hasAdminRole,
            roles: $extractedRoles,
            validRoles: $validRoles,
            hasAdminRole: $hasAdminRole,
        );
    }
}
