<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\MicrosoftEntra;

final readonly class EntraRolesExtractor
{
    /**
     * Prefix-matched role values.
     *
     * A string claim is one role. An array keeps string values. Anything else is empty.
     * The caller supplies the prefix. This class does not read extension configuration.
     *
     * @param string|array<array-key, mixed>|null $roles
     * @return string[] role values (ex: typo3.editor)
     */
    public function extractRoles(mixed $roles, string $prefix): array
    {
        if (is_string($roles)) {
            $rolesList = [trim($roles)];
        } elseif (is_array($roles)) {
            $rolesList = array_map('trim', array_filter($roles, 'is_string'));
        } else {
            $rolesList = [];
        }

        return array_values(array_unique(array_filter(
            $rolesList,
            static fn(string $role): bool => str_starts_with($role, $prefix)
        )));
    }
}
