<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\MicrosoftEntra;

use Lex\Entra\Identity\Configuration\Oauth2ClientProviderSettings;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use TheNetworg\OAuth2\Client\Provider\Azure;
use TYPO3\CMS\Core\Utility\GeneralUtility;

class MicrosoftOauth2ClientProviderFactory implements LoggerAwareInterface
{
    use LoggerAwareTrait;

    public function __construct(
        #[Autowire(expression: 'service("oauth2_client_provider_settings")')]
        protected readonly Oauth2ClientProviderSettings $oauth2ClientProviderSettings
    ){}

    public function make(): Azure
    {
        return GeneralUtility::makeInstance(
            $this->oauth2ClientProviderSettings->getProviderClass(),
            $this->oauth2ClientProviderSettings->getOptions(),
            $this->buildCollaborators($this->oauth2ClientProviderSettings->getCollaborators()),
        );
    }
    protected function buildCollaborators(array $collaboratorSettings): array
    {
        $collaborators = [];
        foreach ($collaboratorSettings as $name => $value) {
            if (is_string($value)) {
                $collaborators[$name] = GeneralUtility::makeInstance($value);
            } else {
                $collaborators[$name] = $value;
            }
        }

        return $collaborators;
    }
}