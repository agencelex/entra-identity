<?php

/**
 * The ext_emconf.php is used in legacy installations not based on Composer to supply information about an extension in
 * the Admin Tools > Extensions module. In these installations the ordering of installed extensions and their dependencies
 * are loaded from this file as well.
 * Changed in version 11.4: In Composer-based installations, the ordering of installed extensions and their dependencies
 * is loaded from the composer.json file, instead of ext_emconf.php
 */

$EM_CONF[$_EXTKEY] = [
    'title'                 => 'Lex Identity & Access for Microsoft Entra ID',
    'description'           => 'Beyond SSO. Microsoft Entra ID (Azure AD) integration for TYPO3: backend authentication, automated user provisioning, role mapping, directory synchronization, account deactivation and Sudo reauthentication.',
    'category'              => 'misc',
    'version'               => '2.0.0',
    'state'                 => 'stable',
    'author'                => 'Lex Dev',
    'author_email'          => 'contact@agencelex.com',
    'author_company'        => 'Agence Lex',

    'constraints' => [
        'depends' => [
            'typo3' => '13.4.13-14.3.99',
        ],
        'conflicts' => [],
        'suggests' => [],
    ],
];