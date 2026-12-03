<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\MicrosoftEntra;

use Lex\Entra\Identity\Error\IncompleteGraphResultException;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use TheNetworg\OAuth2\Client\Provider\Azure;
use TheNetworg\OAuth2\Client\Token\AccessToken;

abstract class AbstractMicrosoftEntraService implements LoggerAwareInterface
{
    use LoggerAwareTrait;

    protected Azure $oauth2ClientProvider;

    public function injectOauth2ClientProvider(Azure $oauthProvider): void
    {
        $this->oauth2ClientProvider = $oauthProvider;
    }

    protected function getAllPages(AccessToken $accessToken, string $uri, array $headers = []): array
    {
        $items = [];
        $nextLink = $uri;
        $seen = [];
        $pages = 0;
        do {
            if (isset($seen[$nextLink])) {
                throw new IncompleteGraphResultException('Microsoft Graph pagination repeated a nextLink. The result is incomplete.', 1772612001);
            }
            $seen[$nextLink] = true;
            $pages++;
            if ($pages > 200) {
                throw new IncompleteGraphResultException('Microsoft Graph pagination exceeded 200 pages. The result is incomplete.', 1772612002);
            }
            $page = $this->oauth2ClientProvider->get(
                $nextLink,
                $accessToken,
                $headers,
                true
            );
            if (!is_array($page) || array_key_exists('error', $page) || !isset($page['value']) || !is_array($page['value'])) {
                throw new IncompleteGraphResultException('Microsoft Graph returned an incomplete page. The result is not evidence that assignments were removed.', 1772612003);
            }
            foreach ($page['value'] as $item) {
                if (is_array($item)) {
                    $items[] = $item;
                }
            }
            $nextLink = isset($page['@odata.nextLink']) && is_string($page['@odata.nextLink'])
                ? $page['@odata.nextLink']
                : '';
        } while ($nextLink !== '');

        return $items;
    }
}