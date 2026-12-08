<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\MicrosoftEntra\Delegated;

use Firebase\JWT\JWK;
use Firebase\JWT\JWT;
use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings;
use Lex\Entra\Identity\Security\SudoMode\Strategy\SudoModeStrategyInterface;
use RuntimeException;
use TYPO3\CMS\Core\Http\RequestFactory;

final readonly class SudoModeOidcService
{
    private const ENTRA_IAT_TOLERANCE = 360;

    public function __construct(private ExtensionSettings $settings, private RequestFactory $http) {}

    /** @param array<string, mixed> $challenge */
    public function authorizationUrl(array $challenge, string $state, SudoModeStrategyInterface $strategy): string
    {
        $config = $this->settings->getOauth2ClientProviderSettings();
        $params = [
            'client_id' => $config->getClientId(),
            'response_type' => 'code',
            'response_mode' => 'query',
            'scope' => 'openid profile',
            'redirect_uri' => $challenge['redirectUri'],
            'state' => $state,
            'nonce' => $challenge['nonce'],
            'prompt' => 'login',
            'code_challenge_method' => 'S256',
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', (string)$challenge['verifier'], true)), '+/', '-_'), '='),
        ];
        // Extensions may add requirements, never override the baseline OAuth parameters.
        return $this->base() . '/oauth2/v2.0/authorize?' . http_build_query($params + $strategy->authorizationParameters(), '', '&', PHP_QUERY_RFC3986);
    }

    /** @param array<string, mixed> $challenge @return array<string, mixed> */
    public function exchange(#[\SensitiveParameter] string $code, #[\SensitiveParameter] array $challenge): array
    {
        $config = $this->settings->getOauth2ClientProviderSettings();
        $result = $this->json($this->base() . '/oauth2/v2.0/token', 'POST', [
            'form_params' => [
                'grant_type' => 'authorization_code', 'client_id' => $config->getClientId(),
                'client_secret' => $config->getClientSecret(), 'code' => $code,
                'redirect_uri' => $challenge['redirectUri'], 'code_verifier' => $challenge['verifier'],
            ],
        ]);
        $jwt = $result['id_token'] ?? null;

        /*
        $payload = json_decode(
            JWT::urlsafeB64Decode(explode('.', $jwt)[1]),
            true
        );

        error_log('SUDO TOKEN RECEIVED: ' . json_encode([
                'now' => time(),
                'iat' => $payload['iat'] ?? null,
                'exp' => $payload['exp'] ?? null,
                'nbf' => $payload['nbf'] ?? null,
                'auth_time' => $payload['auth_time'] ?? null,
                'remaining' => ($payload['exp'] ?? 0) - time(),
                'jwt_timestamp' => JWT::$timestamp,
                'jwt_leeway' => JWT::$leeway,
            ]));
        */

        if (!is_string($jwt) || strlen($jwt) > 65536) {
            throw new RuntimeException('Missing or invalid ID token.');
        }
        $jwks = $this->json($this->base() . '/discovery/v2.0/keys', 'GET');
        $issuer = $this->base() . '/v2.0';
        $keys = array_filter(is_array($jwks['keys'] ?? null) ? $jwks['keys'] : [], static function (mixed $key) use ($issuer): bool {
            return is_array($key) && ($key['kty'] ?? null) === 'RSA' && ($key['use'] ?? null) === 'sig'
                && ($key['alg'] ?? 'RS256') === 'RS256'
                && (!isset($key['issuer']) || $key['issuer'] === $issuer
                    || $key['issuer'] === 'https://login.microsoftonline.com/{tenantid}/v2.0');
        });

        /*
        $payload = json_decode(
            JWT::urlsafeB64Decode(explode('.', $jwt)[1]),
            true
        );

        error_log('SUDO JWT DEBUG: ' . json_encode([
                'server_time' => gmdate('c'),
                'issued_at' => gmdate('c', $payload['iat']),
                'expires_at' => gmdate('c', $payload['exp']),
                'delta_seconds' => $payload['exp'] - time(),
            ]));
        */

        $claims = (array)JWT::decode($jwt, JWK::parseKeySet(['keys' => array_values($keys)], 'RS256'));
        $this->validateClaims($claims, $challenge, time());
        return $claims;
    }

    /** @param array<string, mixed> $claims @param array<string, mixed> $challenge */
    public function validateClaims(array $claims, array $challenge, int $now): void
    {
        $config = $this->settings->getOauth2ClientProviderSettings();
        $tenant = strtolower($config->getTenant());
        $iat = $claims['iat'] ?? null;
        $authTime = $claims['auth_time'] ?? null;
        $exp = $claims['exp'] ?? null;
        $nbf = $claims['nbf'] ?? null;
        $tid = $claims['tid'] ?? null;
        $created = (int)$challenge['created'];

        if (($claims['iss'] ?? null) !== $this->base() . '/v2.0' || ($claims['ver'] ?? null) !== '2.0'
            || ($claims['aud'] ?? null) !== $config->getClientId()
            || (isset($claims['azp']) && $claims['azp'] !== $config->getClientId())
            || $tid !== $tenant || $tid !== $challenge['tenantId']
            || ($claims['oid'] ?? null) !== $challenge['objectId'] || !is_string($claims['sub'] ?? null) || $claims['sub'] === ''
            || !is_string($claims['nonce'] ?? null) || !hash_equals((string)$challenge['nonce'], $claims['nonce'])
            || !is_int($iat) || !is_int($authTime) || !is_int($exp) || !is_int($nbf)
            || $exp <= $now || $nbf > $now || $iat > $now + 60 || $authTime > $now + 60
            || $iat < $created - self::ENTRA_IAT_TOLERANCE || $authTime < $created - 60 || $authTime > $iat + self::ENTRA_IAT_TOLERANCE || $exp <= $iat) {
            throw new RuntimeException('ID token does not meet the Sudo authentication requirements.');
        }
    }

    private function base(): string
    {
        return 'https://login.microsoftonline.com/' . strtolower($this->settings->getOauth2ClientProviderSettings()->getTenant());
    }

    /** @param array<string, mixed> $options @return array<string, mixed> */
    private function json(string $url, string $method, #[\SensitiveParameter] array $options = []): array
    {
        $response = $this->http->request($url, $method, $options + [
            'timeout' => 15, 'connect_timeout' => 5, 'allow_redirects' => false, 'verify' => true, 'http_errors' => false,
            'headers' => ['Accept' => 'application/json'],
        ]);
        if ($response->getStatusCode() !== 200) {
            throw new RuntimeException('Microsoft Entra request failed.');
        }
        $raw = $response->getBody()->read(1048577);
        if (strlen($raw) > 1048576 || !$response->getBody()->eof()) {
            throw new RuntimeException('Microsoft Entra response too large.');
        }
        $data = json_decode($raw, true, 32, JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new RuntimeException('Invalid Microsoft Entra response.');
        }
        return $data;
    }
}
