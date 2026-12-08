<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Tests\Unit\Security\SudoMode;

use Firebase\JWT\JWT;
use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings;
use Lex\Entra\Identity\Security\SudoMode\Strategy\SudoModeStrategyInterface;
use Lex\Entra\Identity\Service\MicrosoftEntra\Delegated\SudoModeOidcService;
use PHPUnit\Framework\Attributes\AllowMockObjectsWithoutExpectations;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Http\RequestFactory;

#[AllowMockObjectsWithoutExpectations]
final class SudoModeOidcServiceTest extends TestCase
{
    private const TENANT = '11111111-1111-4111-8111-111111111111';
    private const CLIENT = '22222222-2222-4222-8222-222222222222';
    private const OBJECT = '33333333-3333-4333-8333-333333333333';

    private function settings(): ExtensionSettings
    {
        return new ExtensionSettings(['backend' => ['oauth2ClientProvider' => ['options' => [
            'clientId' => self::CLIENT, 'clientSecret' => 'test-only', 'tenant' => self::TENANT, 'scopes' => ['openid'],
        ]]]]);
    }

    /** @return array<string,mixed> */
    private function challenge(int $now): array
    {
        return ['tenantId' => self::TENANT, 'objectId' => self::OBJECT, 'created' => $now - 10,
            'nonce' => 'nonce-for-test', 'verifier' => str_repeat('a', 64), 'redirectUri' => 'https://example.invalid/callback'];
    }

    /** @return array<string,mixed> */
    private function claims(int $now): array
    {
        return ['tid' => self::TENANT, 'oid' => self::OBJECT, 'aud' => self::CLIENT,
            'iss' => 'https://login.microsoftonline.com/' . self::TENANT . '/v2.0', 'ver' => '2.0', 'sub' => 'subject',
            'iat' => $now - 2, 'nbf' => $now - 2, 'exp' => $now + 300, 'auth_time' => $now - 3,
            'nonce' => 'nonce-for-test', 'roles' => ['typo3.editor']];
    }

    public function testStrategyCannotReplaceMandatoryOAuthParameters(): void
    {
        $strategy = new class implements SudoModeStrategyInterface {
            public function identifier(): string { return 'test-policy'; }
            public function authorizationParameters(): array { return ['prompt' => 'none', 'nonce' => 'wrong', 'claims' => '{"test":true}']; }
            public function accepts(array $claims, int $challengeCreatedAt, int $now): bool { return false; }
        };
        $service = new SudoModeOidcService($this->settings(), $this->createMock(RequestFactory::class));
        $url = $service->authorizationUrl($this->challenge(time()), 'state', $strategy);
        parse_str((string)parse_url($url, PHP_URL_QUERY), $params);
        self::assertSame('login', $params['prompt']);
        self::assertSame('nonce-for-test', $params['nonce']);
        self::assertSame('S256', $params['code_challenge_method']);
        self::assertArrayNotHasKey('max_age', $params);
        self::assertSame('openid profile', $params['scope']);
        self::assertSame('{"test":true}', $params['claims']);
        self::assertSame(rtrim(strtr(base64_encode(hash('sha256', str_repeat('a', 64), true)), '+/', '-_'), '='), $params['code_challenge']);
    }

    public function testMicrosoftEntraBackdatedIssuedAtAccepted(): void
    {
        $now = time();
        $claims = $this->claims($now);

        $claims['iat'] = $now - 300;
        $claims['nbf'] = $now - 300;
        $claims['auth_time'] = $now - 2;
        $claims['exp'] = $now + 3600;

        $service = new SudoModeOidcService(
            $this->settings(),
            $this->createMock(RequestFactory::class)
        );

        $this->expectNotToPerformAssertions();

        $service->validateClaims(
            $claims,
            $this->challenge($now),
            $now
        );
    }

    public function testExcessivelyBackdatedIssuedAtRejected(): void
    {
        $now = time();
        $challenge = $this->challenge($now);
        $claims = $this->claims($now);

        $claims['iat'] = $challenge['created'] - 361;

        $service = new SudoModeOidcService(
            $this->settings(),
            $this->createMock(RequestFactory::class)
        );

        $this->expectException(\RuntimeException::class);

        $service->validateClaims($claims, $challenge, $now);
    }

    public function testFreshClaimsAccepted(): void
    {
        $this->expectNotToPerformAssertions();

        $now = time();
        $service = new SudoModeOidcService($this->settings(), $this->createMock(RequestFactory::class));
        $service->validateClaims($this->claims($now), $this->challenge($now), $now);
    }

    #[DataProvider('invalidClaims')]
    public function testInvalidClaimsRejected(string $claim, mixed $value): void
    {
        $now = time();
        $claims = $this->claims($now);
        $claims[$claim] = $value;
        $service = new SudoModeOidcService($this->settings(), $this->createMock(RequestFactory::class));
        $this->expectException(\RuntimeException::class);
        $service->validateClaims($claims, $this->challenge($now), $now);
    }

    /** @return iterable<string,array{string,mixed}> */
    public static function invalidClaims(): iterable
    {
        yield 'wrong audience' => ['aud', 'other'];
        yield 'wrong issuer' => ['iss', 'https://example.invalid'];
        yield 'wrong tenant' => ['tid', 'other'];
        yield 'wrong account' => ['oid', 'other'];
        yield 'nonce substitution' => ['nonce', 'other'];
        yield 'wrong authorized party' => ['azp', 'other'];
        yield 'old authentication' => ['auth_time', 1];
        yield 'missing authentication time' => ['auth_time', null];
        yield 'old issue time' => ['iat', 1];
        yield 'expired token' => ['exp', 1];
        yield 'future token' => ['nbf', PHP_INT_MAX];
        yield 'missing subject' => ['sub', ''];
        yield 'wrong version' => ['ver', '1.0'];
    }

    public function testSignedTokenIsVerifiedAgainstTenantJwks(): void
    {
        $now = time();
        $key = openssl_pkey_new(['private_key_type' => OPENSSL_KEYTYPE_RSA, 'private_key_bits' => 2048]);
        self::assertNotFalse($key);
        $details = openssl_pkey_get_details($key);
        self::assertIsArray($details);
        $rsa = $details['rsa'];
        $base64 = static fn(string $data): string => rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
        $jwt = JWT::encode($this->claims($now), $key, 'RS256', 'test-key');
        $http = $this->createMock(RequestFactory::class);
        $http->expects(self::exactly(2))->method('request')->willReturnOnConsecutiveCalls(
            new JsonResponse(['id_token' => $jwt]),
            new JsonResponse(['keys' => [['kty' => 'RSA', 'use' => 'sig', 'kid' => 'test-key', 'alg' => 'RS256', 'n' => $base64($rsa['n']), 'e' => $base64($rsa['e'])]]])
        );
        $service = new SudoModeOidcService($this->settings(), $http);
        self::assertSame(self::OBJECT, $service->exchange('code', $this->challenge($now))['oid']);
    }
}
