<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\MicrosoftEntra\Application;

use Lex\Entra\Identity\Configuration\Oauth2ClientProviderSettings;
use Lex\Entra\Identity\Service\MicrosoftEntra\AbstractMicrosoftEntraService;
use Lex\Entra\Identity\Service\MicrosoftEntra\Support\HasODataParameters;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use TheNetworg\OAuth2\Client\Token\AccessToken;

class UserService extends AbstractMicrosoftEntraService
{
    use HasODataParameters;

    public function __construct(
        #[Autowire(expression: 'service("oauth2_client_provider_settings")')]
        protected readonly Oauth2ClientProviderSettings $oauth2ClientProviderSettings)
    {}

    /**
     * Fields requested for every direct user read and direct group member read.
     * signInSessionsValidFromDateTime is omitted by Graph unless it is selected.
     * JSON null means Entra has not invalidated refresh tokens. A timestamp means
     * refresh tokens issued before that instant are dead. The same User.Read.All
     * permission that returns accountEnabled returns this property.
     *
     * @see https://learn.microsoft.com/en-us/graph/api/resources/user#properties
     */
    public const array USER_SELECT = ['id', 'accountEnabled', 'displayName', 'givenName', 'surname', 'mail', 'userPrincipalName', 'preferredLanguage', 'userType', 'signInSessionsValidFromDateTime'];

    public function getById(AccessToken $accessToken, string $id, array $select = self::USER_SELECT): array
    {
        $selectStr = implode(',', array_unique(array_filter(array_map('trim', $select))));

        return $this->oauth2ClientProvider->get('users/' . rawurlencode($id) . '?$select=' . $selectStr, $accessToken);
    }

    /** @return array<int, array<string, mixed>> */
    public function getDirectGroupUsers(AccessToken $accessToken, string $groupId, array $select = self::USER_SELECT): array
    {
        $queryString = $this->buildODataQueryString(
            select: $select,
            top: 999
        );

        return $this->getAllPages(
            $accessToken,
            'groups/' . rawurlencode($groupId) . '/members/microsoft.graph.user?' . $queryString,
            ['ConsistencyLevel' => 'eventual']
        );
    }

    public function fetchProfilePhoto(AccessToken $accessToken, string $id, ?string $size = null): ?string
    {
        return $this->oauth2ClientProvider->get('users/' . rawurlencode($id) . '/photo/$value', $accessToken);
    }
}