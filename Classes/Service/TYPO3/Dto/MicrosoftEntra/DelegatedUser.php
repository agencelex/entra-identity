<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\TYPO3\Dto\MicrosoftEntra;

use TheNetworg\OAuth2\Client\Token\AccessToken;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final readonly class DelegatedUser extends AbstractAzureUser
{
    public function __construct(
        AccessToken $accessToken,
        string $id,
        string $tenantId,
        string $displayName,
        string $firstName,
        string $lastName,
        string $userPrincipalName,
        string $email,
        array $roles
    )
    {
        parent::__construct(
            $accessToken,
            $id,
            $tenantId,
            $displayName,
            $firstName,
            $lastName,
            $userPrincipalName,
            $email,
            $roles
        );
    }

    public static function fromGraph(AccessToken $accessToken, array $record, array $roles, string $tenantId = ''): static
    {
        $givenName = trim($record['given_name'] ?? '');
        $familyName = trim($record['family_name'] ?? '');
        $displayName = trim($record['name'] ?? join(' ', [$givenName, $record['family_name'] ?? '']));
        $upn = trim($record['upn'] ?? '');
        $verifiedEmails = $record['verified_primary_email'] ?? [];
        $normalizedEmail = strtolower(is_array($verifiedEmails) ? $verifiedEmails[0] ?? '' : $verifiedEmails);
        $email = GeneralUtility::validEmail($normalizedEmail) ? $normalizedEmail : (GeneralUtility::validEmail($upn) ? $upn : '');
        $claimedTenant = trim((string)($record['tid'] ?? ''));

        return new static(
            accessToken: $accessToken,
            id: (string)($record['oid'] ?? ''),
            tenantId: $claimedTenant !== '' ? $claimedTenant : $tenantId,
            displayName: $displayName,
            firstName: $givenName,
            lastName: $familyName,
            userPrincipalName: !empty($upn) ? $upn : trim($record['preferred_username'] ?? ''),
            email: $email,
            roles: $roles
        );
    }
}