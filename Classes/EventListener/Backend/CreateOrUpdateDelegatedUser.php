<?php declare(strict_types=1);

namespace Lex\Entra\Identity\EventListener\Backend;

use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings;
use Lex\Entra\Identity\Domain\Repository\Backend\UserRepository;
use Lex\Entra\Identity\Event\DelegatedBackendUserLookupEvent;
use Lex\Entra\Identity\Service\TYPO3\Backend\DelegatedUserSynchronizationService;
use Lex\Entra\Identity\Service\TYPO3\Dto\MicrosoftEntra\DelegatedUser;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use TYPO3\CMS\Core\Attribute\AsEventListener;

#[AsEventListener(
    identifier: 'lex/entra-identity/create-update-delegated-backend-user',
)]
final class CreateOrUpdateDelegatedUser implements LoggerAwareInterface
{
    use LoggerAwareTrait;

    public function __construct(
        private readonly ExtensionSettings                   $extensionSettings,
        private readonly DelegatedUserSynchronizationService $userService,
        //private readonly UserRepository                      $backendUserRepository
    ){}

    public function __invoke(DelegatedBackendUserLookupEvent $event): void
    {
        if(!$this->canCreateOrUpdateUser()) {
            // TODO : Log this decision
            return;
        }

        $accessToken = $event->getAccessToken();

        $remoteUserData = $event->getRemoteUser()->toArray();
        $roles = $remoteUserData['roles'] ?? [];
        $remoteUser = DelegatedUser::fromGraph($accessToken, $remoteUserData, $roles);
        $typo3User = $event->getTypo3User();

        /*
        // We comment this because it can lead to a race condition. Two users can have been created with the same email address.
        // It's better to put in place mechanisms that link local users to their Microsoft account before logging in.

        if(null === $typo3User) {
            $verifiedEmails = $remoteUser->claim('verified_primary_email') ?: [];
            $email = is_array($verifiedEmails) ? $verifiedEmails[0] ?? '' : (string)$verifiedEmails;
            $typo3User = $this->backendUserRepository->findByUsernameOrEmail(
                username: $remoteUser->claim('preferred_username') ?: $email,
                email: null,
                additionalWhereExpression: $event->getDbUser()['enable_clause'] ?? null
            );
        }
        */

        

        if(null === $typo3User && $this->canCreateUser()) {
            $typo3User = $this->userService->createAndLinkUser($remoteUser);
            $this->logger->info('New backend user created successfully ', ['uid' => $typo3User['uid']]);
        } elseif(null !== $typo3User && $this->canUpdateUser()) {
            $this->userService->syncUser($remoteUser, $typo3User);
            $this->logger->info(sprintf('User uid=%d updated successfully', $typo3User['uid']));
        } else {
            // TODO : Log this decision
            return;
        }


        $event->setTypo3User($typo3User);
    }

    public function canCreateUser(): bool
    {
        return $this->extensionSettings->isLoginEnabled()
            && $this->extensionSettings->canCreateUserOnLogin();

    }

    public function canUpdateUser(): bool
    {
        return $this->extensionSettings->isLoginEnabled()
            &&  $this->extensionSettings->canUpdateUserOnLogin();

    }

    public function canCreateOrUpdateUser(): bool
    {
        return $this->extensionSettings->isLoginEnabled()
            && (
                $this->extensionSettings->canCreateUserOnLogin()
                || $this->extensionSettings->canUpdateUserOnLogin()
            );
    }
}