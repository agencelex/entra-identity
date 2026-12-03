<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Form\Element;

use Lex\Entra\Identity\Domain\Repository\Backend\UserRepository;
use TYPO3\CMS\Backend\Form\Element\AbstractFormElement;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class BackendUserIdentityElement extends AbstractFormElement
{
    public function render(): array
    {
        $result = $this->initializeResultArray();
        $uid = (int)($this->data['databaseRow']['uid'] ?? 0);
        $identity = $uid > 0
            ? GeneralUtility::makeInstance(UserRepository::class)->findIdentityByBackendUser($uid)
            : null;

        if ($identity === null) {
            $result['html'] = '<div class="form-control-wrap">Not linked</div>';
            return $result;
        }

        $tenant = htmlspecialchars((string)$identity[UserRepository::IDENTITY_TENANT_ID], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $object = htmlspecialchars((string)$identity[UserRepository::IDENTITY_OBJECT_ID], ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $result['html'] = '<div class="form-control-wrap"><div>Tenant ID: ' . $tenant . '</div><div>Object ID: ' . $object . '</div></div>';

        return $result;
    }
}
