<?php declare(strict_types=1);

use Lex\Entra\Identity\Extension;

return [
    'dependencies' => ['core', 'backend'],
    'imports' => [
        '@lex/' . Extension::extensionKeySlugified() . '/' => 'EXT:' . Extension::KEY .'/Resources/Public/JavaScript/',
    ],
];
