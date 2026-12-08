<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Configuration\Backend;

use Lex\Entra\Identity\Configuration\AbstractExtensionSettings;
use Lex\Entra\Identity\Configuration\Oauth2ClientProviderSettings;
use Lex\Entra\Identity\Extension;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use TYPO3\CMS\Core\Http\ApplicationType;
use TYPO3\CMS\Core\Utility\GeneralUtility;

readonly class ExtensionSettings extends AbstractExtensionSettings
{
    private DirectorySyncSettings $directorySyncSettings;

    public function __construct(
        array $extensionConfiguration
    )
    {
        parent::__construct(
            $extensionConfiguration,
            ApplicationType::BACKEND
            );

        $this->directorySyncSettings = new DirectorySyncSettings($this->get('backend.directorySync', []));
    }
    public function isDefaultLoginDisabled(): bool
    {
        return $this->boolean('backend.disableDefaultLogin', true);
    }

    public function getLogoutCooldownInSeconds(): int
    {
        return (int)($this->get('backend.logoutCooldownInSeconds', 180));
    }

    public function hideUnlinkButtonToNonAdmins(): bool
    {
        return $this->boolean('backend.hideUnlinkButtonToNonAdmins', true);
    }

    public function getSudoModeStrategy(): string
    {
        $value = $this->get('backend.sudoMode.strategy', 'reauthentication');
        return is_string($value) ? $value : '';
    }

    public function getSudoModeMissingOriginPolicy(): string
    {
        $value = $this->get('backend.sudoMode.missingOriginPolicy', 'native');
        return is_string($value) ? $value : '';
    }

    public function getDirectorySyncSettings(): DirectorySyncSettings
    {
        return $this->directorySyncSettings;
    }

}