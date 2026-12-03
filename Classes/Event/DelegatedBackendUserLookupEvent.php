<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Event;

use League\OAuth2\Client\Provider\AbstractProvider;
use League\OAuth2\Client\Provider\ResourceOwnerInterface;
use League\OAuth2\Client\Token\AccessTokenInterface;
use Psr\Http\Message\ServerRequestInterface;
use TheNetworg\OAuth2\Client\Provider\AzureResourceOwner;
use TheNetworg\OAuth2\Client\Token\AccessToken;

final class DelegatedBackendUserLookupEvent
{
    public function __construct(
        private readonly AccessToken $accessToken,
        private readonly AzureResourceOwner $remoteUser,
        private ?array $typo3User,
        private readonly array $db_user,
        private readonly ServerRequestInterface $request
    ) {
    }

    public function getAccessToken(): AccessToken
    {
        return $this->accessToken;
    }

    public function getRemoteUser(): AzureResourceOwner
    {
        return $this->remoteUser;
    }

    public function getTypo3User(): ?array
    {
        return $this->typo3User;
    }

    public function setTypo3User(array $typo3User): void
    {
        $this->typo3User = $typo3User;
    }

    /**
     * @return array
     */
    public function getDbUser(): array
    {
        return $this->db_user;
    }

    public function getRequest(): ServerRequestInterface
    {
        return $this->request;
    }
}
