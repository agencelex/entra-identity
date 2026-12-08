<?php declare(strict_types=1);

namespace Lex\Entra\Identity\EventListener\Backend;

use Lex\Entra\Identity\Session\AuthenticationOriginService;
use Lex\Entra\Identity\Session\FreshAuthenticationGrant;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Authentication\Event\AfterUserLoggedInEvent;

/** The login grant is request-local; it cannot be carried into a subsequent local login. */
final class RecordAuthenticationOriginListener
{
    private ?FreshAuthenticationGrant $pending = null;

    public function __construct(private readonly AuthenticationOriginService $origin) {}

    #[AsEventListener(identifier: 'lex/entra-identity/sudo-origin-pending')]
    public function remember(FreshAuthenticationGrant $event): void
    {
        $this->pending = $event;
    }

    #[AsEventListener(identifier: 'lex/entra-identity/sudo-origin-confirmed')]
    public function confirm(AfterUserLoggedInEvent $event): void
    {
        $user = $event->getUser();
        if (!$user instanceof BackendUserAuthentication) {
            return;
        }
        $pending = $this->pending;
        $this->pending = null;
        $request = $event->getRequest();
        // The PSR-7 request may be cloned by the core. Match the one-time OAuth callback state and code.
        $query = $request?->getQueryParams() ?? [];
        $original = $pending?->request->getQueryParams() ?? [];
        $matches = $pending !== null && is_string($query['state'] ?? null) && $query['state'] !== ''
            && $query['state'] === ($original['state'] ?? null)
            && is_string($query['code'] ?? null) && $query['code'] !== '' && $query['code'] === ($original['code'] ?? null);
        $this->origin->record($user, $matches ? $pending->claims : null);
    }
}
