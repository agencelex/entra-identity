<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\MicrosoftEntra\Delegated;

use GuzzleHttp\Exception\GuzzleException;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use Lex\Entra\Identity\Service\MicrosoftEntra\AbstractMicrosoftEntraService;
use Lex\Entra\Identity\Session\SessionManager;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TheNetworg\OAuth2\Client\Provider\AzureResourceOwner;
use TheNetworg\OAuth2\Client\Token\AccessToken;

#[Autoconfigure(public: true)]
class ResourceOwnerService extends AbstractMicrosoftEntraService
{
    public const string OAUTH2_REDIRECT_URI_OPTION = 'redirect_uri';
    public const string OAUTH2_AUTHORIZATION_STATE_OPTION = 'state';
    public const string OAUTH2_AUTHORIZATION_CODE_OPTION = 'code';

    public function __construct(
        protected readonly SessionManager $sessionManager,
    ){}

    public function buildAuthorizationUrl(array $overrideOptions = []): string
    {
        return $this->oauth2ClientProvider->getAuthorizationUrl($overrideOptions);
    }

    public function getAccessToken(string $code, array $overrideOptions = []): ?AccessToken
    {

        try {
            $candidate = $this->oauth2ClientProvider->getAccessToken(
                'authorization_code',
                array_merge(
                    $overrideOptions,
                    [
                        self::OAUTH2_AUTHORIZATION_CODE_OPTION => $code
                    ]
                )
            );

            return $candidate instanceof AccessToken ? $candidate : null;

        } catch (GuzzleException $e) {
            $this->logger->warning($e->getMessage());
        } catch (IdentityProviderException $e) {
            $this->logger->warning($e->getMessage());
        }

        return null;
    }

    /**
     * @param AccessToken $accessToken
     * @return AzureResourceOwner|null
     */
    public function getResourceOwner(AccessToken $accessToken): ?AzureResourceOwner
    {
        try {
            $candidate = $this->oauth2ClientProvider->getResourceOwner($accessToken);
            return $candidate instanceof AzureResourceOwner ? $candidate : null;
        } catch (GuzzleException $e) {
            $this->logger->warning($e->getMessage());
        } catch (IdentityProviderException $e) {
            $this->logger->warning($e->getMessage());
        }

        return null;
    }

    /**
     * Get the specified profilePhoto
     *
     * @param AccessToken $accessToken
     * @param string|null $size A photo size. The supported sizes of HD photos on Microsoft 365 are as follows:
     *      48x48, 64x64, 96x96, 120x120, 240x240, 360x360, 432x432, 504x504, and 648x648. Photos can be any dimension
     *      if they're stored in Microsoft Entra ID.
     * @return string|null
     */
    public function fetchProfilePhoto(AccessToken $accessToken, ?string $size = null): ?string
    {
        try {
            return $this->oauth2ClientProvider->get('me/photo/$value', $accessToken);
        } catch (GuzzleException $e) {
            $this->logger->warning($e->getMessage());
        } catch (IdentityProviderException $e) {
            $this->logger->warning($e->getMessage());
        }

        return null;
    }

    /*
    public function getMemberships(AccessToken $accessToken): mixed
    {
        try {
            return $this->oauth2ClientProvider->get('me/memberOf', $accessToken);
        } catch (GuzzleException $e) {
            $this->logger->warning($e->getMessage());
        } catch (IdentityProviderException $e) {
            $this->logger->warning($e->getMessage());
        }

        return null;
    }

    protected function getRef(AccessToken $accessToken, string $uri): string
    {
        $version = $accessToken->getIdTokenClaims()['ver'] ?? $this->oauth2ClientProvider->defaultEndPointVersion ?: $this->oauth2ClientProvider::ENDPOINT_VERSION_1_0;
        return  'v' . ltrim($version, 'v') . '/' . ltrim($uri, '/');
    }
    */
}