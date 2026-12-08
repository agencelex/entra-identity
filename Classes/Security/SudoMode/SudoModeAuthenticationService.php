<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Security\SudoMode;

use Lex\Entra\Identity\Configuration\Backend\SudoModeSettings;
use Lex\Entra\Identity\Security\SudoMode\Strategy\SudoModeStrategyInterface;
use Lex\Entra\Identity\Service\MicrosoftEntra\Delegated\SudoModeOidcService;
use Lex\Entra\Identity\Service\TYPO3\Backend\AppRoleAccessService;
use Lex\Entra\Identity\Session\AuthenticationOriginService;
use Psr\Log\LogLevel;
use Throwable;
use TYPO3\CMS\Backend\Security\SudoMode\Access\AccessStorage;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;

final readonly class SudoModeAuthenticationService
{
    public const string PROOF_PREFIX = 'lex-entra-sudo:';
    private const int CHALLENGE_TTL = 300;
    private const int PROOF_TTL = 60;

    public function __construct(
        private SudoModeSettings $settings,
        private AuthenticationOriginService $origin,
        private SudoModeChallengeStore $store,
        private SudoModeOidcService $oidc,
        private AppRoleAccessService $roles,
        private AccessStorage $nativeClaims,
        private SudoModeStrategyInterface $strategy,
        private SudoModeAuditLogger $audit,
    ) {}

    public function requiresMicrosoft(): bool
    {
        $user = $this->origin->currentUser();
        return $user !== null && $this->isFeatureActive() && $this->origin->get($user) !== null;
    }

    /**
     * Called by the verify listener when Microsoft verification does not apply to this request.
     * Returns whether TYPO3's native verification may proceed.
     *
     * Native verification is always allowed for local, break-glass/CLI, switched-user and unlinked
     * accounts. The only case decided here is a linked account whose session has no recorded Microsoft
     * origin: it follows backend.sudoMode.missingOriginPolicy, and is logged either way.
     */
    public function allowsNativeVerification(): bool
    {
        try {
            if (!$this->isFeatureActive()) {
                return true;
            }
            $state = $this->origin->classify();
            if ($state !== AuthenticationOriginService::STATE_MISSING) {
                return true;
            }
            $allowed = $this->settings->allowsNativeFallbackWithoutOrigin();
            $this->audit->record($allowed ? 'native_fallback_used' : 'native_fallback_refused', LogLevel::WARNING, $this->context($this->activeUser()) + [
                'origin_state' => $state, 'fallback_policy' => $this->settings->getMissingOriginPolicy(),
            ]);
            return $allowed;
        } catch (Throwable $failure) {
            $this->audit->denied('native_fallback_check_failed', $failure, $this->context($this->activeUser()));
            // Never let a storage failure turn a strict policy into a downgrade.
            return $this->settings->allowsNativeFallbackWithoutOrigin();
        }
    }

    /** @return array{url:string,state:string} */
    public function start(string $claimId, string $redirectUri): array
    {
        $context = [];
        try {
            [$user, $origin] = $this->requireOrigin();
            $context = $this->context($user, $origin);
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
            $this->audit->record('start_succeeded', LogLevel::INFO, $context);
            return ['url' => $url, 'state' => $state];
        } catch (Throwable $failure) {
            $this->audit->denied('start_denied', $failure, $context ?: $this->context($this->activeUser()));
            throw $failure;
        }
    }

    public function finish(#[\SensitiveParameter] string $state, #[\SensitiveParameter] string $code): string
    {
        $context = [];
        try {
            [$user, $origin] = $this->requireOrigin();
            $context = $this->context($user, $origin);
            $binding = $this->origin->binding($user);
            $challenge = $this->store->consume($state, $binding, 'challenge', time());
            if ($challenge === null) {
                throw new SudoModeDeniedException('challenge_unknown_or_expired');
            }
            if (($challenge['policy'] ?? null) !== $this->strategy->identifier()) {
                throw new SudoModeDeniedException('policy_changed');
            }
            if (($challenge['tenantId'] ?? null) !== $origin['tenantId'] || ($challenge['objectId'] ?? null) !== $origin['objectId']) {
                throw new SudoModeDeniedException('identity_mismatch');
            }
            if ($code === '' || strlen($code) > 16384) {
                throw new SudoModeDeniedException('code_invalid');
            }
            $this->requireClaim((string)$challenge['claim']);
            $claims = $this->oidc->exchange($code, $challenge);
            if (!$this->strategy->accepts($claims, (int)$challenge['created'], time())) {
                throw new SudoModeDeniedException('strategy_rejected');
            }
            $decision = $this->roles->evaluate($claims['roles'] ?? null);
            $previous = is_array($origin['roles'] ?? null) ? $origin['roles'] : [];
            $current = $decision->validRoles;
            sort($previous, SORT_STRING);
            sort($current, SORT_STRING);
            if (!$decision->granted) {
                throw new SudoModeDeniedException('roles_not_granted');
            }
            if ($user->isAdmin() && !$decision->hasAdminRole) {
                throw new SudoModeDeniedException('admin_role_withdrawn');
            }
            if ($previous !== $current || ($origin['admin'] ?? null) !== $decision->hasAdminRole) {
                throw new SudoModeDeniedException('roles_changed');
            }
            if (!$this->origin->stillLinked($user, $origin)) {
                throw new SudoModeDeniedException('identity_unlinked');
            }
            $this->requireClaim((string)$challenge['claim']);
            if ((int)$challenge['created'] + self::CHALLENGE_TTL <= time()) {
                throw new SudoModeDeniedException('challenge_expired');
            }
            $proof = bin2hex(random_bytes(32));
            $this->store->put($proof, $binding, 'proof', [
                'claim' => $challenge['claim'], 'policy' => $challenge['policy'],
                'tenantId' => $origin['tenantId'], 'objectId' => $origin['objectId'],
            ], time() + self::PROOF_TTL);
            $this->audit->record('finish_succeeded', LogLevel::INFO, $context);
            return self::PROOF_PREFIX . $proof;
        } catch (Throwable $failure) {
            $this->audit->denied('finish_denied', $failure, $context ?: $this->context($this->activeUser()));
            throw $failure;
        }
    }

    /** Never throws: any refusal, expected or not, is logged and returned as false. */
    public function verify(#[\SensitiveParameter] string $password, string $claimId): bool
    {
        $context = [];
        try {
            if (!str_starts_with($password, self::PROOF_PREFIX)) {
                throw new SudoModeDeniedException('not_a_proof');
            }
            [$user, $origin] = $this->requireOrigin();
            $context = $this->context($user, $origin);
            $this->requireClaim($claimId);
            $proof = $this->store->consume(substr($password, strlen(self::PROOF_PREFIX)), $this->origin->binding($user), 'proof', time());
            if ($proof === null) {
                throw new SudoModeDeniedException('proof_unknown_or_expired');
            }
            if (($proof['claim'] ?? null) !== $claimId) {
                throw new SudoModeDeniedException('proof_claim_mismatch');
            }
            if (($proof['policy'] ?? null) !== $this->strategy->identifier()) {
                throw new SudoModeDeniedException('proof_policy_mismatch');
            }
            if (($proof['tenantId'] ?? null) !== $origin['tenantId'] || ($proof['objectId'] ?? null) !== $origin['objectId']) {
                throw new SudoModeDeniedException('proof_identity_mismatch');
            }
            $this->audit->record('verify_succeeded', LogLevel::INFO, $context);
            return true;
        } catch (Throwable $failure) {
            $this->audit->denied('verify_denied', $failure, $context ?: $this->context($this->activeUser()));
            return false;
        }
    }

    private function isFeatureActive(): bool
    {
        return $this->settings->isIntegrationEnabled()
            && ($this->settings->isEnabled() || $this->strategy->identifier() !== 'reauthentication-v1');
    }

    /** @return array{BackendUserAuthentication,array<string,mixed>} */
    private function requireOrigin(): array
    {
        $user = $this->origin->currentUser();
        if ($user === null || !$this->requiresMicrosoft()) {
            throw new SudoModeDeniedException('not_available');
        }
        if (!$this->settings->isRecognized()) {
            throw new SudoModeDeniedException('strategy_unrecognized');
        }
        $origin = $this->origin->get($user);
        if ($origin === null || !$this->origin->stillLinked($user, $origin)) {
            throw new SudoModeDeniedException('identity_unlinked');
        }
        return [$user, $origin];
    }

    private function requireClaim(string $id): void
    {
        if (!preg_match('/\A[a-f0-9]{40}\z/D', $id)) {
            throw new SudoModeDeniedException('claim_malformed');
        }
        $claim = $this->nativeClaims->findClaimById($id);
        if ($claim === null || $claim->expiration <= time()) {
            throw new SudoModeDeniedException('claim_expired_or_unknown');
        }
    }

    private function activeUser(): ?BackendUserAuthentication
    {
        $user = $GLOBALS['BE_USER'] ?? null;
        return $user instanceof BackendUserAuthentication ? $user : null;
    }

    /**
     * Audit context. Identifiers only; never a code, proof, state, nonce, verifier or token.
     *
     * @param array<string, mixed>|null $origin
     * @return array<string, mixed>
     */
    private function context(?BackendUserAuthentication $user, ?array $origin = null): array
    {
        return array_filter([
            'be_user' => $user !== null ? (int)$user->getUserId() : null,
            'tenant_id' => is_string($origin['tenantId'] ?? null) ? $origin['tenantId'] : null,
            'object_id' => is_string($origin['objectId'] ?? null) ? $origin['objectId'] : null,
            'policy' => $this->strategy->identifier(),
        ], static fn(mixed $value): bool => $value !== null && $value !== 0);
    }
}
