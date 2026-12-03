<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\MicrosoftEntra\Delegated;

use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Crypto\Random;

/**
 * OAuth2 "state" storage for flows started by an already authenticated backend user
 * (e.g. linking an Entra account from the User Settings).
 *
 * Unlike {@see AuthorizationStateService} (login flow, no TYPO3 session yet), the state is kept
 * in the TYPO3 backend user session: no dedicated cookie is needed, and the state is bound to
 * the backend user who started the flow.
 */
class BackendUserAuthorizationStateService
{
    protected const string SESSION_STATE_KEY = 'lex_entra_identity_link_state';

    // 7min30. Recommended TTL: between 5 and 10 minutes
    protected const int STATE_TTL = (7 * 60) + 30;

    public function __construct(
        protected readonly Random $random,
    ) {}

    public function createAndStore(BackendUserAuthentication $backendUser, int $backendUserUid): string
    {
        $state = $this->random->generateRandomHexString(32);
        $backendUser->setAndSaveSessionData(static::SESSION_STATE_KEY, [
            'state' => $state,
            'created_at' => time(),
            'be_user' => $backendUserUid,
        ]);

        return $state;
    }

    public function validateAndConsume(string $candidate, BackendUserAuthentication $backendUser, int $backendUserUid): bool
    {
        $data = $backendUser->getSessionData(static::SESSION_STATE_KEY);
        if (!is_array($data)) {
            return false;
        }

        // One-time use: consume the state whatever the outcome
        $backendUser->setAndSaveSessionData(static::SESSION_STATE_KEY, null);

        $storedState = (string)($data['state'] ?? '');

        return $storedState !== ''
            && $candidate !== ''
            && hash_equals($storedState, $candidate)
            && (int)($data['be_user'] ?? 0) === $backendUserUid
            && (time() - (int)($data['created_at'] ?? 0)) <= static::STATE_TTL;
    }
}
