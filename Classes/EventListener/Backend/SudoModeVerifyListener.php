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

    public function __invoke(SudoModeVerifyEvent $event): void
    {
        // Native Install Tool and local account verification are never replaced.
        if ($event->isUseInstallToolPassword() || !$this->sudo->requiresMicrosoft()) {
            return;
        }
        try {
            if ($this->sudo->verify($event->getPassword(), $event->getClaim()->id)) {
                $event->setVerified(true);
                return;
            }
        } catch (\Throwable) {
            // Never allow an unavailable strategy or storage failure to downgrade authentication.
        }
        // The core otherwise falls back to the local password after this event.
        throw new PropagateResponseException(new JsonResponse(['message' => 'invalidPassword'], 403), 1785700001);
    }
}
