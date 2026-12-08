<?php declare(strict_types=1);

use Lex\Entra\Identity\Controller\Backend\EntraLinkController;
use Lex\Entra\Identity\Controller\Backend\SudoModeController;
use Lex\Entra\Identity\Extension;

return [
    'lex_entra_identity_sudo_callback' => [
        'path' => '/' . Extension::extensionKeySlugified() . '/sudo/callback',
        'methods' => ['GET'],
        'access' => 'public', // Disable the need of a TYPO3 token since this is a callback from Entra
        'target' => SudoModeController::class . '::callback',
    ],
    'lex_entra_identity_link_start' => [
        'path' => '/' . Extension::extensionKeySlugified() . '/link/start',
        'target' => EntraLinkController::class . '::start',
    ],
    'lex_entra_identity_link_callback' => [
        'path' => '/' . Extension::extensionKeySlugified() . '/link/callback',
        'access' => 'public', // Disable the need of a TYPO3 token since this is a callback from Entra
        'target' => EntraLinkController::class . '::callback',
    ],
];