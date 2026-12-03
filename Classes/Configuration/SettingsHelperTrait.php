<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Configuration;

use TYPO3\CMS\Core\Utility\ArrayUtility;

trait SettingsHelperTrait
{
    protected readonly array $configuration;

    protected function boolean(string $path, bool $default): bool
    {
        $candidate = $this->get($path, $default);
        return is_bool($candidate) ? $candidate : filter_var($candidate, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? $default;
    }

    protected function get(string $path, mixed $default = null): mixed
    {
        return ArrayUtility::isValidPath($this->configuration, $path, '.')? ArrayUtility::getValueByPath($this->configuration, $path, '.') : $default;
    }
}