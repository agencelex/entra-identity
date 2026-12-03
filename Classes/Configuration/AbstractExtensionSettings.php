<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Configuration;

use Lex\Entra\Identity\Extension;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use TYPO3\CMS\Core\Http\ApplicationType;
use TYPO3\CMS\Core\Utility\ArrayUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

abstract readonly class AbstractExtensionSettings
{
    use SettingsHelperTrait;

    protected Oauth2ClientProviderSettings $oauth2ClientProviderSettings;

    protected string $applicationTypeStr;

    public function __construct(array $extensionConfiguration, protected ApplicationType $applicationType)
    {
        $this->configuration = $extensionConfiguration;

        $this->applicationTypeStr = $this->applicationType->isBackend() ? 'backend' : 'frontend';

        $oauth2ClientProviderSettingsPath = "$this->applicationTypeStr.oauth2ClientProvider";
        $this->oauth2ClientProviderSettings = GeneralUtility::makeInstance(Oauth2ClientProviderSettings::class, $this->get($oauth2ClientProviderSettingsPath, []));
    }

    public function isEnabled(): bool
    {
        return $this->boolean("$this->applicationTypeStr.enable", true);
    }

    public function isLoginEnabled(): bool
    {
        return $this->boolean("$this->applicationTypeStr.enableLogin", true);
    }

    public function canCreateUserOnLogin(): bool
    {
        return $this->boolean("$this->applicationTypeStr.createUserOnLogin", false);
    }

    public function canUpdateUserOnLogin(): bool
    {
        return $this->boolean("$this->applicationTypeStr.updateUserOnLogin", false);
    }

    public function getOauth2ClientProviderSettings(): Oauth2ClientProviderSettings
    {
        return $this->oauth2ClientProviderSettings;
    }
}