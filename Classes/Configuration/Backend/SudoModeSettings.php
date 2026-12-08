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

    public function isRecognized(): bool
    {
        return in_array($this->settings->getSudoModeStrategy(), ['native', 'reauthentication'], true);
    }
}
