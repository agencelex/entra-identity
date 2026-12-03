<?php declare(strict_types=1);

use Lex\Entra\Identity\Middleware\Backend\AutoRedirectToMicrosoftEntraMiddleware;
use Lex\Entra\Identity\Middleware\Backend\BackendLogoutCooldownMiddleware;
use Lex\Entra\Identity\Middleware\Backend\RedirectToIntendedMiddleware;
use Lex\Entra\Identity\Middleware\SetRequestGlobally;

return [
    'backend' => [
        'lex/entra-identity/set-request-in-globals-array' => [
            'target' => SetRequestGlobally::class,
            'after' => [
                'typo3/cms-backend/backend-routing'
            ],
            'before' => [ // Before everything that we've developed
                'lex/entra-identity/backend/logout-cooldown',
                //'lex/entra-identity/frontend/logout-cooldown',
            ],
        ],
        'lex/entra-identity/backend/logout-cooldown' => [
            'target' => BackendLogoutCooldownMiddleware::class,
            'after' => [
                'typo3/cms-backend/backend-routing'
            ],
            'before' => [
                'lex/entra-identity/backend/auto-redirect-to-microsoft',
            ],
        ],
        'lex/entra-identity/backend/auto-redirect-to-microsoft' => [
            'target' => AutoRedirectToMicrosoftEntraMiddleware::class,
            'after' => [
                'typo3/cms-backend/backend-routing'
            ],
            // The idea: redirect before TYPO3 displays the login form
            'before' => [
                'typo3/cms-backend/authentication',
            ],
        ],
        'lex/entra-identity/backend/redirect-to-intended' => [
            'target' => RedirectToIntendedMiddleware::class,
            // The idea: redirect after the user has been authenticated but before the request reaches the login controller
            'after' => [
                'typo3/cms-backend/authentication',
            ],
        ],
    ],
];
