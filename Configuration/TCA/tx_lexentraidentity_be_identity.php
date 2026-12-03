<?php declare(strict_types=1);

defined('TYPO3') or die();

return [
    'ctrl' => [
        'title' => 'Microsoft Entra backend identity',
        'label' => 'object_id',
        'label_alt' => 'tenant_id,be_user',
        'label_alt_force' => true,
        'hideTable' => true,
        'rootLevel' => 1,
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'searchFields' => 'tenant_id,object_id',
        'iconfile' => 'EXT:lex_entra_identity/Resources/Public/Icons/Extension.png',
    ],
    'types' => [
        '0' => [
            'showitem' => 'be_user,tenant_id,object_id',
        ],
    ],
    'columns' => [
        'be_user' => [
            'label' => 'Backend user',
            'config' => ['type' => 'number', 'readOnly' => true],
        ],
        'tenant_id' => [
            'label' => 'Tenant ID',
            'config' => ['type' => 'input', 'readOnly' => true, 'size' => 40],
        ],
        'object_id' => [
            'label' => 'Object ID',
            'config' => ['type' => 'input', 'readOnly' => true, 'size' => 40],
        ],
    ],
];
