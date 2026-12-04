<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Event\Backend;

use Lex\Entra\Identity\Service\TYPO3\Dto\MicrosoftEntra\AbstractAzureUser;
use TheNetworg\OAuth2\Client\Provider\AzureResourceOwner;
use TYPO3\CMS\Core\Http\ApplicationType;

final class RolesExtractedFromMicrosoftEntraEvent
{
    public function __construct(
        private readonly array $roles,
        private array $userRecord,
        private readonly AbstractAzureUser $remoteUser,
        private readonly ApplicationType $applicationType
    )
    {}

    public function getRemoteUser(): AbstractAzureUser
    {
        return $this->remoteUser;
    }

    /**
     * @return array<string, mixed>
     */
    public function getUserRecord(): array
    {
        return $this->userRecord;
    }

    public function setUserRecord(array $userRecord): void
    {
        $this->userRecord = $userRecord;
    }

    public function getRoles(): array
    {
        return $this->roles;
    }

    /**
     * @return ApplicationType
     */
    public function getApplicationType(): ApplicationType
    {
        return $this->applicationType;
    }
}