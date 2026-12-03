<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\MicrosoftEntra\Application;

use Lex\Entra\Identity\Service\MicrosoftEntra\AbstractMicrosoftEntraService;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TheNetworg\OAuth2\Client\Token\AccessToken;
use Throwable;

#[Autoconfigure(public: true)]
class AuthenticationService extends AbstractMicrosoftEntraService
{
    public const string MICROSOFT_GRAPH_RESOURCE_APP_ID_URL = 'https://graph.microsoft.com';

    public function getAccessToken(): AccessToken
    {
        try {
            // See https://learn.microsoft.com/en-us/graph/auth-v2-service?tabs=http
            $candidate = $this->oauth2ClientProvider->getAccessToken(
                'client_credentials',
                [
                    'scope' => self::MICROSOFT_GRAPH_RESOURCE_APP_ID_URL . '/.default',
                ]
            );
        } catch (Throwable $exception) {
            throw new RuntimeException('Unable to obtain a Microsoft Graph application token: ' . $exception->getMessage(), 1772301003, $exception);
        }

        if (!$candidate instanceof AccessToken) {
            throw new RuntimeException('The OAuth provider did not return a TheNetworg AccessToken for client_credentials.', 1772301004);
        }

        return $candidate;
    }
}