<?php declare(strict_types=1);

use Lex\Entra\Identity\Controller\Backend\EntraUserSettingsAjaxController;
use Lex\Entra\Identity\Extension;

return [
    'lex_entra_identity_user_settings_meta' => [
        'path' => '/' . Extension::extensionKeySlugified() . '/user-settings/meta',
        'target' => EntraUserSettingsAjaxController::class . '::meta',
    ],
    'lex_entra_identity_user_settings_unlink' => [
        'path' => '/' . Extension::extensionKeySlugified() . '/user-settings/unlink',
        'target' => EntraUserSettingsAjaxController::class . '::unlink',
    ],
];