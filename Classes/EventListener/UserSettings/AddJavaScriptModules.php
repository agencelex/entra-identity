<?php declare(strict_types=1);

namespace Lex\Entra\Identity\EventListener\UserSettings;

use Lex\Entra\Identity\Extension;
use TYPO3\CMS\Core\Attribute\AsEventListener;
use TYPO3\CMS\Setup\Event\AddJavaScriptModulesEvent;

#[AsEventListener(
    identifier: 'lex/entra-identity/add-user-settings-js',
)]
final readonly class AddJavaScriptModules
{
    public function __invoke(AddJavaScriptModulesEvent $event): void
    {
        $event->addJavaScriptModule('@lex/' . Extension::extensionKeySlugified() . '/backend/user-settings/entra-linking.js');
    }
}