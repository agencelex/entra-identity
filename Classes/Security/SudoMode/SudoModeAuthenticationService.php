<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Security\SudoMode;

use Lex\Entra\Identity\Configuration\Backend\SudoModeSettings;
use Lex\Entra\Identity\Security\SudoMode\Strategy\SudoModeStrategyInterface;
use Lex\Entra\Identity\Service\MicrosoftEntra\Delegated\SudoModeOidcService;
use Lex\Entra\Identity\Service\TYPO3\Backend\AppRoleAccessService;
use Lex\Entra\Identity\Session\AuthenticationOriginService;
use RuntimeException;
use TYPO3\CMS\Backend\Security\SudoMode\Access\AccessStorage;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;

final readonly class SudoModeAuthenticationService
{
    public const PROOF_PREFIX = 'lex-entra-sudo:';
    private const CHALLENGE_TTL = 300;
    private const PROOF_TTL = 60;

    public function __construct(
        private SudoModeSettings $settings,
        private AuthenticationOriginService $origin,
        private SudoModeChallengeStore $store,
        private SudoModeOidcService $oidc,
        private AppRoleAccessService $roles,
        private AccessStorage $nativeClaims,
        private SudoModeStrategyInterface $strategy,
    ) {}

    public function requiresMicrosoft(): bool
    {
        $user = $this->origin->currentUser();
        return $this->settings->isIntegrationEnabled() && $user !== null && $this->origin->get($user) !== null
            && ($this->settings->isEnabled() || $this->strategy->identifier() !== 'reauthentication-v1');
    }

    /** @return array{url:string,state:string} */
    public function start(string $claimId, string $redirectUri): array
    {
        [$user, $origin] = $this->requireOrigin();
        $this->requireClaim($claimId);
        $state = bin2hex(random_bytes(32));
        $now = time();
        $challenge = [
            'claim' => $claimId, 'created' => $now, 'nonce' => bin2hex(random_bytes(32)),
            'verifier' => bin2hex(random_bytes(32)), 'redirectUri' => $redirectUri,
            'tenantId' => $origin['tenantId'], 'objectId' => $origin['objectId'],
            'policy' => $this->strategy->identifier(),
        ];
        $url = $this->oidc->authorizationUrl($challenge, $state, $this->strategy);
        $this->store->put($state, $this->origin->binding($user), 'challenge', $challenge, $now + self::CHALLENGE_TTL);
        return ['url' => $url, 'state' => $state];
    }

    public function finish(#[\SensitiveParameter] string $state, #[\SensitiveParameter] string $code): string
    {
        [$user, $origin] = $this->requireOrigin();
        $binding = $this->origin->binding($user);
        $challenge = $this->store->consume($state, $binding, 'challenge', time());
        if ($challenge === null || ($challenge['policy'] ?? null) !== $this->strategy->identifier()
            || ($challenge['tenantId'] ?? null) !== $origin['tenantId'] || ($challenge['objectId'] ?? null) !== $origin['objectId']
            || $code === '' || strlen($code) > 16384) {
            throw new RuntimeException('Invalid Sudo challenge.');
        }
        $this->requireClaim((string)$challenge['claim']);
        $claims = $this->oidc->exchange($code, $challenge);
        if (!$this->strategy->accepts($claims, (int)$challenge['created'], time())) {
            throw new RuntimeException('Sudo strategy requirements not satisfied.');
        }
        $decision = $this->roles->evaluate($claims['roles'] ?? null);
        $previous = is_array($origin['roles'] ?? null) ? $origin['roles'] : [];
        $current = $decision->validRoles;
        sort($previous, SORT_STRING);
        sort($current, SORT_STRING);
        if (!$decision->granted || ($user->isAdmin() && !$decision->hasAdminRole)
            || $previous !== $current || ($origin['admin'] ?? null) !== $decision->hasAdminRole
            || !$this->origin->stillLinked($user, $origin)) {
            throw new RuntimeException('Microsoft Entra authorization changed; sign in again.');
        }
        $this->requireClaim((string)$challenge['claim']);
        if ((int)$challenge['created'] + self::CHALLENGE_TTL <= time()) {
            throw new RuntimeException('Sudo challenge expired.');
        }
        $proof = bin2hex(random_bytes(32));
        $this->store->put($proof, $binding, 'proof', [
            'claim' => $challenge['claim'], 'policy' => $challenge['policy'],
            'tenantId' => $origin['tenantId'], 'objectId' => $origin['objectId'],
        ], time() + self::PROOF_TTL);
        return self::PROOF_PREFIX . $proof;
    }

    public function verify(#[\SensitiveParameter] string $password, string $claimId): bool
    {
        if (!str_starts_with($password, self::PROOF_PREFIX)) {
            return false;
        }
        [$user, $origin] = $this->requireOrigin();
        $this->requireClaim($claimId);
        $proof = $this->store->consume(substr($password, strlen(self::PROOF_PREFIX)), $this->origin->binding($user), 'proof', time());
        return $proof !== null && ($proof['claim'] ?? null) === $claimId
            && ($proof['policy'] ?? null) === $this->strategy->identifier()
            && ($proof['tenantId'] ?? null) === $origin['tenantId'] && ($proof['objectId'] ?? null) === $origin['objectId'];
    }

    /** @return array{BackendUserAuthentication,array<string,mixed>} */
    private function requireOrigin(): array
    {
        $user = $this->origin->currentUser();
        if ($user === null || !$this->requiresMicrosoft() || !$this->settings->isRecognized()) {
            throw new RuntimeException('Microsoft Sudo is not available.');
        }
        $origin = $this->origin->get($user);
        if ($origin === null || !$this->origin->stillLinked($user, $origin)) {
            throw new RuntimeException('Microsoft identity is no longer linked.');
        }
        return [$user, $origin];
    }

    private function requireClaim(string $id): void
    {
        if (!preg_match('/\A[a-f0-9]{40}\z/D', $id)) {
            throw new RuntimeException('Invalid native Sudo claim.');
        }
        $claim = $this->nativeClaims->findClaimById($id);
        if ($claim === null || $claim->expiration <= time()) {
            throw new RuntimeException('Native Sudo claim expired.');
        }
    }
}
