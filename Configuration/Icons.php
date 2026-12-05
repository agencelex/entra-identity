<?php

declare(strict_types=1);

// Documentation: https://docs.typo3.org/m/typo3/reference-coreapi/main/en-us/ApiOverview/Icon/Index.html

use Lex\Entra\Identity\Extension;
use TYPO3\CMS\Core\Imaging\IconProvider\BitmapIconProvider;
use TYPO3\CMS\Core\Imaging\IconProvider\SvgIconProvider;

$extensionKey = Extension::KEY;
$slugifiedExtensionKey = str_replace('_', '-', $extensionKey); // lex-entra-identity

$iconConfiguration = [];

$imgIcons = [
    'microsoft-entra-login-identifier'              => 'Login/micosoft_entra_login_white.png',
    $slugifiedExtensionKey . '-identity'            => 'Models/tx_lexentraidentity_be_identity.svg',
    $slugifiedExtensionKey . '-role-group-map'      => 'Models/tx_lexentraidentity_be_role_group_map.svg',
    $slugifiedExtensionKey . '-sync-run'            => 'Models/tx_lexentraidentity_be_sync_run.svg',
];

foreach ($imgIcons as $name => $file) {
    $iconConfiguration[$name] = [
        'provider' => str_ends_with($file, '.svg') ? SvgIconProvider::class : BitmapIconProvider::class,
        'source'   => "EXT:$extensionKey/Resources/Public/Icons/$file",
    ];
}

// Add FontAwesome icons here if needed

return $iconConfiguration;