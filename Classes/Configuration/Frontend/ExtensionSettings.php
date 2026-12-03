<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Configuration\Frontend;

use Lex\Entra\Identity\Configuration\AbstractExtensionSettings;
use TYPO3\CMS\Core\Http\ApplicationType;

final readonly class ExtensionSettings extends AbstractExtensionSettings
{
    public function __construct(
        array $extensionConfiguration
    )
    {
        parent::__construct(
            $extensionConfiguration,
            ApplicationType::FRONTEND
        );;
    }
}