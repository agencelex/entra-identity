<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Configuration\Backend;

final readonly class SudoModeSettings
{
    public function __construct(private ExtensionSettings $settings) {}

    public function isEnabled(): bool
    {
        return $this->isIntegrationEnabled() && $this->settings->getSudoModeStrategy() !== 'native';
    }

    public function isIntegrationEnabled(): bool
    {
        return $this->settings->isEnabled() && $this->settings->isLoginEnabled();
    }

    /**
     * A linked account whose session has no recorded Microsoft origin may use native verification only
     * when the policy is exactly "native". Any other value, including a typo, refuses (fail closed).
     */
    public function allowsNativeFallbackWithoutOrigin(): bool
    {
        return $this->settings->getSudoModeMissingOriginPolicy() === 'native';
    }

    public function getMissingOriginPolicy(): string
    {
        return $this->allowsNativeFallbackWithoutOrigin() ? 'native' : 'refuse';
    }

    public function isRecognized(): bool
    {
        return in_array($this->settings->getSudoModeStrategy(), ['native', 'reauthentication'], true);
    }
}
