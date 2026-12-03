<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\TYPO3\Dto\MicrosoftEntra;

use TheNetworg\OAuth2\Client\Token\AccessToken;

abstract readonly class AbstractAzureUser
{
    public array $roles;
    public string $id;
    public string $tenantId;

    public function __construct(
        public AccessToken $accessToken,
        string $id,
        string $tenantId,
        public string $displayName,
        public string $firstName,
        public string $lastName, // surname/family name
        public string $userPrincipalName, // usename/upn
        public string $email,
        array $roles,
    ){
        $this->id = strtolower(trim($id));
        $this->tenantId = strtolower(trim($tenantId));
        $this->roles = array_values(array_unique(array_filter($roles, 'is_string')));
    }

    public static abstract function fromGraph(AccessToken $accessToken, array $record, array $roles, string $tenantId = ''): static;
}