<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\MicrosoftEntra\Application;

use Lex\Entra\Identity\Service\MicrosoftEntra\AbstractMicrosoftEntraService;
use Lex\Entra\Identity\Service\MicrosoftEntra\Support\HasODataParameters;
use TheNetworg\OAuth2\Client\Token\AccessToken;

class ServicePrincipalService extends AbstractMicrosoftEntraService
{
    use HasODataParameters;

    public function getById(AccessToken $accessToken, string $servicePrincipalId, array $select = ['id', 'appId', 'displayName', 'appRoles']): array
    {
        $queryString = $this->buildODataQueryString($select);

        return $this->oauth2ClientProvider->get("servicePrincipals/$servicePrincipalId" . $queryString, $accessToken);
    }

    public function getByApplicationId(AccessToken $accessToken, string $applicationId, array $select = ['id', 'appId', 'displayName', 'appRoles']): array
    {
        $queryString = $this->buildODataQueryString($select);

        return $this->oauth2ClientProvider->get("servicePrincipals(appId='$applicationId')" . $queryString, $accessToken);
    }

    // Get all ServicePrincipals (has nextLink, so we must loop to get all pages): /servicePrincipals?$select=...&skipToken=...

    // Get the list of owners of a ServicePrincipal: /servicePrincipals/{id}/owners

    // Get the list of appRoles of a ServicePrincipal: /servicePrincipals/{id}/appRoles

    // List/Create users or groups assigned to this application

    public function getAssignedToById(AccessToken $accessToken, string $servicePrincipalId, array $select = ['appRoleId', 'principalId', 'principalDisplayName', 'principalType', 'resourceId']): array
    {
        $queryString = $this->buildODataQueryString($select);

        return $this->getAllPages($accessToken, "servicePrincipals/$servicePrincipalId/appRoleAssignedTo" . $queryString);
    }

    public function getAssignedToByApplicationId(AccessToken $accessToken, string $applicationId, array $select = ['appRoleId', 'principalId', 'principalDisplayName', 'principalType', 'resourceId']): array
    {
        $queryString = $this->buildODataQueryString($select);

        $uri = "servicePrincipals(appId='$applicationId')/appRoleAssignedTo" . $queryString;

        return $this->getAllPages($accessToken, $uri);
    }
}