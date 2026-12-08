<?php declare(strict_types=1);

namespace Lex\Entra\Identity\EventListener\Backend;

use Lex\Entra\Identity\Security\SudoMode\SudoModeAuthenticationService;
use TYPO3\CMS\Backend\Security\SudoMode\Event\SudoModeVerifyEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Http\PropagateResponseException;

#[AsEventListener(identifier: 'lex/entra-identity/sudo-verify')]
final readonly class SudoModeVerifyListener
{
    public function __construct(private SudoModeAuthenticationService $sudo) {}

    /**
     * @throws PropagateResponseException
     */
    public function __invoke(SudoModeVerifyEvent $event): void
    {
        // The core's Install Tool password verification is never replaced.
        if ($event->isUseInstallToolPassword()) {
            return;
        }
        if (!$this->sudo->requiresMicrosoft()) {
            // Local, break-glass, switched-user and unlinked accounts keep native verification.
            // A linked account without a recorded Microsoft origin follows missingOriginPolicy (and is logged).
            if ($this->sudo->allowsNativeVerification()) {
                return;
            }

            $this->refuse();
        }

        try {
            if ($this->sudo->verify($event->getPassword(), $event->getClaim()->id)) {
                $event->setVerified(true);
                return;
            }
        } catch (\Throwable) {
            // Never allow an unavailable strategy or storage failure to downgrade authentication.
        }

        $this->refuse();
    }

    private function refuse(): never
    {
        // The core otherwise falls back to the local password after this event.
        throw new PropagateResponseException(new JsonResponse(['message' => 'invalidPassword'], 403), 1785700001);
    }
}
