<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\TYPO3\Backend;

/**
 * Result of comparing received Microsoft Entra AppRoles with live TYPO3 mappings.
 */
final readonly class AppRoleAccessDecision
{
    /**
     * @param string[] $roles Prefix-matched AppRoles received from Microsoft Entra
     * @param string[] $validRoles Received AppRoles that have a live mapping row
     */
    public function __construct(
        public bool $granted,
        public array $roles,
        public array $validRoles,
        public bool $hasAdminRole,
    ) {}

    public static function granted(): self
    {
        return new self(granted: true, roles: [], validRoles: [], hasAdminRole: false);
    }

    public function receivedRoleList(): string
    {
        return $this->roles === [] ? 'none' : implode(', ', $this->roles);
    }
}
