<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Configuration\Backend;

use Lex\Entra\Identity\Configuration\SettingsHelperTrait;
use Lex\Entra\Identity\Utility\Ability as Ability;;

use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Core\Utility\ArrayUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final readonly class DirectorySyncSettings
{
    use Ability\CanManipulateCsvFormat;
    use SettingsHelperTrait;

    public function __construct(array $configuration)
    {
        $this->configuration = $configuration;
    }

    public function isSyncEnabled(): bool
    {
        return $this->boolean('enable', false);
    }

    public function canCreateMissingUsers(): bool
    {
        return $this->boolean('createMissingUsers', false);
    }

    public function canUpdateUsers(): bool
    {
        return $this->boolean('updateUsers', true);
    }

    public function canDisableMissingUsers(): bool
    {
        return $this->boolean('disableMissingUsers', false);
    }

    public function canDisableUnlinkedUsers(): bool
    {
        return $this->boolean('disableUnlinkedUsers', false);
    }

    public function canReactivateManagedUsers(): bool
    {
        return $this->boolean('reactivateManagedUsers', true);
    }

    public function allowEmptyAssignmentSet(): bool
    {
        return $this->boolean('allowEmptyAssignmentSet', false);
    }

    public function includeGuestUsers(): bool
    {
        return $this->boolean('includeGuestUsers', false);
    }

    public function getAdminAppRole(): string
    {
        return (string)($this->get('adminAppRole', 'typo3.admin'));
    }

    public function enforceAdminRole(): bool
    {
        return $this->boolean('enforceAdminRole', true);
    }

    public function getAppRolePrefix(): string
    {
        return (string)($this->get('appRolePrefix', 'typo3.'));
    }

    public function getDefaultUserLanguage(): string
    {
        return (string)($this->get('backend.defaultUserLanguage', 'default'));
    }

    public function notifyBackendAdministrators(): bool
    {
        return $this->boolean('notifyBackendAdministrators', true);
    }

    public function notifyOnEveryRun(): bool
    {
        return $this->boolean('notifyOnEveryRun', false);
    }

    public function getMaximumDisablePercentage(): float
    {
        $value = (float)$this->get('maximumDisablePercentage', 25);
        return max(0.0, min(100.0, $value));
    }

    public function getMaximumDisableCount(): int
    {
        return max(0, (int)$this->get('maximumDisableCount', 50));
    }

    /** @return int[] */
    public function getProtectedUserUids(): array
    {
        return $this->parseIntCsv((string)$this->get('protectedUserUids', ''));
    }

    /** @return string[] */
    public function getProtectedUsernames(): array
    {
        return array_map('strtolower', $this->parseStringCsv((string)$this->get('protectedUsernames', '')));
    }

    /**
     * Break-glass and CLI accounts. The same predicate is used by login and directory synchronization.
     */
    public function isProtectedAccount(int $uid, string $username): bool
    {
        $username = strtolower(trim($username));

        return str_starts_with($username, '_cli_')
            || in_array($uid, $this->getProtectedUserUids(), true)
            || in_array($username, $this->getProtectedUsernames(), true);
    }

    public function hasProtectedAccountsConfigured(): bool
    {
        return $this->getProtectedUserUids() !== [] || $this->getProtectedUsernames() !== [];
    }

    /** @return string[] */
    public function getNotificationRecipients(): array
    {
        return array_values(array_filter(
            $this->parseStringCsv((string)$this->get('notificationRecipients', '')),
            static fn(string $address): bool => GeneralUtility::validEmail($address)
        ));
    }
}