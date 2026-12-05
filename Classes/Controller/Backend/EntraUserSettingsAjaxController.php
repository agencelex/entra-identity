<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Controller\Backend;

use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings as BackendExtensionSettings;
use Lex\Entra\Identity\Domain\Repository\Backend\UserRepository;
use Lex\Entra\Identity\Service\TYPO3\Backend\DelegatedUserSynchronizationService;
use Lex\Entra\Identity\Utility\Ability as Ability;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Context\UserAspect;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Http\JsonResponse;

#[Autoconfigure(public: true)]
final readonly class EntraUserSettingsAjaxController
{
    use Ability\CanManipulateCsvFormat;
    public function __construct(
        private ConnectionPool $connectionPool,
        private UriBuilder $uriBuilder,
        private Context $context,
        private UserRepository $backendUserRepository,
        private DelegatedUserSynchronizationService $backendUserService,
        private BackendExtensionSettings $backendExtensionSettings
    ){}

    public function meta(ServerRequestInterface $request): ResponseInterface
    {
        $backendUserUid = $this->getBackendUserUid();
        if(!$backendUserUid) {
            return new JsonResponse(['error' => 'Not authenticated'], 403);
        }

        $userRecord = $this->backendUserRepository->find($backendUserUid);
        if(!is_array($userRecord)) {
            return new JsonResponse(['error' => 'User not found'], 404);
        }

        $identity = $this->backendUserRepository->findIdentityByBackendUser((int)$backendUserUid);
        $identifier = (string)($identity[UserRepository::IDENTITY_OBJECT_ID] ?? '');
        $tenantId = (string)($identity[UserRepository::IDENTITY_TENANT_ID] ?? '');
        $linked = $identity !== null;

        $groups = $this->resolveGroupTitles((string)($userRecord['usergroup'] ?? ''));

        $startLinkUrl = (string)$this->uriBuilder->buildUriFromRoute(
            'lex_entra_identity_link_start',
            ['mode' => 'link'],
            UriBuilder::ABSOLUTE_URL
        );
        $startResyncUrl = (string)$this->uriBuilder->buildUriFromRoute(
            'lex_entra_identity_link_start',
            ['mode' => 'resync'],
            UriBuilder::ABSOLUTE_URL
        );

        return new JsonResponse([
            'linked' => $linked,
            'identifierMasked' => $this->mask($identifier),
            'tenantId' => $tenantId,
            'linkedAt' => (int)($userRecord[UserRepository::LINKED_AT_COLUMN_NAME] ?? 0),
            'lastSyncAt' => (int)($userRecord[UserRepository::LAST_SYNC_AT_COLUMN_NAME] ?? 0),
            'lastSyncOk' => (int)($userRecord[UserRepository::LAST_SYNC_OK_COLUMN_NAME] ?? 0),
            'lastSyncMessage' => (string)($userRecord[UserRepository::LAST_SYNC_MESSAGE_COLUMN_NAME] ?? ''),
            'groups' => $groups, // array of titles
            'isAdmin' => $this->isUserRecordAdmin($userRecord),

            'startLinkUrl' => $startLinkUrl,
            'startResyncUrl' => $startResyncUrl,
        ]);
    }

    public function unlink(ServerRequestInterface $request): ResponseInterface
    {
        $backendUserUid = $this->getBackendUserUid();
        if(!$backendUserUid) {
            return new JsonResponse(['error' => 'Not authenticated'], 401);
        }

        $userRecord = $this->backendUserRepository->find($backendUserUid);
        if(!is_array($userRecord)) {
            return new JsonResponse(['error' => 'User not found'], 404);
        }

        if ($this->backendExtensionSettings->hideUnlinkButtonToNonAdmins() && !$this->isUserRecordAdmin($userRecord)) {
            return new JsonResponse(['error' => 'User cannot be unlinked'], 403);
        }

        $this->backendUserService->unlinkUser($userRecord);

        return new JsonResponse(['ok' => true]);
    }

    private function resolveGroupTitles(string $csv): array
    {
        $uids = $this->parseIntCsv($csv);
        if ($uids === []) {
            return [];
        }

        $qb = $this->connectionPool->getQueryBuilderForTable('be_groups');
        $rows = $qb->select('uid', 'title')
            ->from('be_groups')
            ->where(
                $qb->expr()->in('uid', $qb->createNamedParameter($uids, \TYPO3\CMS\Core\Database\Connection::PARAM_INT_ARRAY)),
                $qb->expr()->eq('deleted', 0),
                $qb->expr()->eq('hidden', 0)
            )
            ->executeQuery()
            ->fetchAllAssociative();

        $titles = [];
        foreach ($rows as $r) {
            $titles[] = (string)($r['title'] ?? '');
        }
        sort($titles);
        return $titles;
    }

    protected function mask(string $identifier): string
    {
        if ($identifier === '') {
            return '';
        }
        $len = strlen($identifier);
        if ($len <= 8) {
            return str_repeat('*', $len);
        }
        return substr($identifier, 0, 4) . '…' . substr($identifier, -4);
    }

    private function getBackendUserUid(): int|bool
    {
        if($this->context->hasAspect('backend.user')) {
            /** @var UserAspect $backendUserAspect */
            $backendUserAspect = $this->context->getAspect('backend.user');
            // Double-check that the user is logged in the backend
            if($backendUserAspect->isLoggedIn()) {
                return (int)$backendUserAspect->get('id');
            }
        }

        return false;
    }

    /**
     * Returns TRUE if the user is admin
     * Basically this function evaluates if the ->user[admin] field has bit 0 set. If so, user is admin.
     *
     * @param array $userRecord
     * @return bool
     */
    private function isUserRecordAdmin(array $userRecord): bool
    {
        return (((int)($userRecord['admin'] ?? 0)) & 1) === 1;
    }
}