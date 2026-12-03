<?php declare(strict_types = 1);

namespace Lex\Entra\Identity\Utility\Concern;

use Exception;
use Lex\Entra\Identity\Extension;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;

trait NeedsExtensionConfiguration
{
    protected array $extensionConfiguration = [];

    public function injectExtensionConfiguration(ExtensionConfiguration $extensionConfiguration): void
    {
        try {
            $this->extensionConfiguration = $extensionConfiguration->get(Extension::KEY);
        } catch (Exception) {

        }
    }
}