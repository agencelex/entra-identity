<?php declare(strict_types=1);

namespace Lex\Entra\Identity\EventListener\UserSettings;

use Lex\Entra\Identity\Extension;
use TYPO3\CMS\Backend\Event\AddUserSettingsJavaScriptModulesEvent;
use TYPO3\CMS\Core\Attribute\AsEventListener;

#[AsEventListener(
    identifier: 'lex/entra-identity/add-user-settings-js',
)]
final readonly class AddJavaScriptModules
{
    public function __invoke(AddUserSettingsJavaScriptModulesEvent $event): void
    {
        $event->addJavaScriptModule('@lex/' . Extension::extensionKeySlugified() . '/backend/user-settings/entra-linking.js');
    }
}