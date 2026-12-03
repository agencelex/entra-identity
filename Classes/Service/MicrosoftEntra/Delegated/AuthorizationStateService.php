<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\MicrosoftEntra\Delegated;

use Lex\Entra\Identity\Session\SessionManager;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Crypto\Random;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class AuthorizationStateService
{
    protected const string SESSION_STATE_KEY = 'lex_entra_identity_state';

    // 7min30. Recommended TTL: between 5 and 10 minutes
    protected const int STATE_TTL = (7 * 60) + 30;

    public function __construct(
        protected readonly SessionManager $sessionManager,
    ){}

    public function createAndStore(?ServerRequestInterface $request = null): string
    {
        $state = $this->generate();
        $this->sessionManager->setAndSaveSessionData(
            static::SESSION_STATE_KEY,
            [
                'state' => $state,
                'created_at' => time(),
            ],
            $request
        );

        return $state;
    }

    public function validateAndConsume(string $candidate, ?ServerRequestInterface $request = null): bool
    {
        $data = $this->sessionManager->getSessionData(
            static::SESSION_STATE_KEY,
            $request
        );
        if (!is_array($data)) {
            // Nothing stored: do not persist (fixate) an empty anonymous session
            return false;
        }

        // One-time use: consume the state whatever the outcome
        $this->sessionManager->setAndSaveSessionData(static::SESSION_STATE_KEY, null, $request);

        $storedState = (string)($data['state'] ?? '');

        return $storedState !== ''
            && $candidate !== ''
            && hash_equals($storedState, $candidate)
            // TTL check
            && (time() - (int)($data['created_at'] ?? 0)) <= static::STATE_TTL;
    }

    protected function generate(): string
    {
        return GeneralUtility::makeInstance(Random::class)->generateRandomHexString(32);
    }
}