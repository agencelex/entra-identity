<?php declare(strict_types=1);

use Lex\Entra\Identity\Controller\Backend\EntraLinkController;
use Lex\Entra\Identity\Extension;

return [
    'lex_entra_identity_link_start' => [
        'path' => '/' . Extension::extensionKeySlugified() . '/link/start',
        'access' => 'public',
        'target' => EntraLinkController::class . '::start',
    ],
    'lex_entra_identity_link_callback' => [
        'path' => '/' . Extension::extensionKeySlugified() . '/link/callback',
        'access' => 'public',
        'target' => EntraLinkController::class . '::callback',
    ],
];