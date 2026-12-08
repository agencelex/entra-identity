<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Session;

use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings;
use Lex\Entra\Identity\Domain\Model\EntraIdentity;
use Lex\Entra\Identity\Domain\Repository\Backend\UserRepository;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;

final readonly class AuthenticationOriginService
{
    private const KEY = 'lex_entra_identity_sudo_origin';

    public function __construct(private UserRepository $users, private ExtensionSettings $settings) {}

    public function currentUser(): ?BackendUserAuthentication
    {
        $user = $GLOBALS['BE_USER'] ?? null;
        if (!$user instanceof BackendUserAuthentication || !$user->getUserId()
            || $user->getSession()->isAnonymous() || $user->getSession()->getUserId() !== $user->getUserId()
            || $user->getOriginalUserIdWhenInSwitchUserMode()
            || $user->getSessionData('mfa')) {
            return null;
        }
        return $user;
    }

    public function binding(BackendUserAuthentication $user): string
    {
        return hash('sha256', $user->getSession()->getIdentifier() . ':' . $user->getUserId());
    }

    /** @param array<string, mixed>|null $grant */
    public function record(BackendUserAuthentication $user, ?array $grant): void
    {
        $uid = (int)$user->getUserId();
        $identity = $grant === null ? null : EntraIdentity::tryFrom(
            (string)($grant['tenantId'] ?? ''), (string)($grant['objectId'] ?? '')
        );
        $linked = $uid > 0 && $identity !== null ? $this->users->findIdentityByBackendUser($uid) : null;
        if ($grant === null || ($grant['backendUserUid'] ?? null) !== $uid || $identity === null
            || $linked === null || $linked['tenant_id'] !== $identity->tenantId || $linked['object_id'] !== $identity->objectId
            || $this->settings->getDirectorySyncSettings()->isProtectedAccount($uid, (string)($user->user['username'] ?? ''))) {
            $user->setAndSaveSessionData(self::KEY, null);
            return;
        }
        $user->setAndSaveSessionData(self::KEY, [
            'binding' => $this->binding($user), 'uid' => $uid,
            'tenantId' => $identity->tenantId, 'objectId' => $identity->objectId,
            'roles' => $grant['roles'] ?? [], 'admin' => $grant['hasAdminRole'] ?? false,
        ]);
    }

    /** @return array<string, mixed>|null */
    public function get(BackendUserAuthentication $user): ?array
    {
        $data = $user->getSessionData(self::KEY);
        if (!is_array($data) || ($data['uid'] ?? null) !== $user->getUserId()
            || ($data['binding'] ?? null) !== $this->binding($user)
            || $this->settings->getDirectorySyncSettings()->isProtectedAccount((int)$user->getUserId(), (string)($user->user['username'] ?? ''))) {
            return null;
        }
        return $data;
    }

    /** @param array<string, mixed> $origin */
    public function stillLinked(BackendUserAuthentication $user, array $origin): bool
    {
        $linked = $this->users->findIdentityByBackendUser((int)$user->getUserId());
        return $linked !== null && $linked['tenant_id'] === ($origin['tenantId'] ?? null)
            && $linked['object_id'] === ($origin['objectId'] ?? null);
    }
}
