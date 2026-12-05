<?php declare(strict_types=1);

use Lex\Entra\Identity\Extension;

defined('TYPO3') or die();

$extensionKey = Extension::KEY;
$table = 'tx_lexentraidentity_be_role_group_map';
$lll = 'LLL:EXT:' . $extensionKey . '/Resources/Private/Language/locallang_db.xlf:' . $table;
$slugifiedExtensionKey = str_replace('_', '-', $extensionKey); // lex-entra-identity

return [
    'ctrl' => [
        'hideTable' => false,
        'title' => 'tx_lexentraidentity_be_role_group_map',
        'label' => 'role_value',
        'label_alt' => 'be_group,note',
        'label_alt_force' => 1,
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'delete' => 'deleted',
        'sortby' => 'sorting',
        'versioningWS' => false,
        'cruser_id' => 'cruser_id',
        'enablecolumns' => [
            'disabled' => 'hidden',
            'starttime' => 'starttime',
            'endtime' => 'endtime',
        ],
        'searchFields' => 'role_value,note',
        'typeicon_classes' => [
            'default' => $slugifiedExtensionKey . '-role-group-map',
        ],
        // Like the be_users TCA configuration
        'adminOnly' => true,
        'rootLevel' => 1
    ],
    'columns' => [
        'hidden' => [
            'exclude' => true,
            'label' => 'LLL:EXT:core/Resources/Private/Language/locallang_general.xlf:LGL.enabled',
            'config' => [
                'type' => 'check',
                'renderType' => 'checkboxToggle',
                'items' => [
                    [
                        0 => '',
                        'labelChecked' => 'Enabled',
                        'labelUnchecked' => 'Disabled',
                        'invertStateDisplay' => true
                    ]
                ],
            ],
        ],
        'role_value' => [
            'exclude' => true,
            'label' => 'AppRole value (claim "roles")',
            'config' => [
                'type' => 'input',
                'size' => 40,
                'eval' => 'trim,required',
                'max' => 191,
                'placeholder' => 'typo3.editor',
                'required' => true,
            ],
        ],
        'be_group' => [
            'label' => 'TYPO3 Backend User Group',
            'config' => [
                'exclude' => true,
                'type' => 'select',
                'renderType' => 'selectSingle',
                'foreign_table' => 'be_groups',
                'foreign_table_where' => 'AND be_groups.deleted=0 AND be_groups.hidden=0 ORDER BY be_groups.title',
                'minitems' => 1,
                'maxitems' => 1,
                'default' => 0,
                'items' => [
                    ['', 0],
                ],
                'required' => true,
            ],
        ],
        'note' => [
            'label' => 'Note',
            'config' => [
                'type' => 'input',
                'size' => 60,
                'eval' => 'trim',
                'max' => 255,
            ],
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => '
                --div--;LLL:EXT:core/Resources/Private/Language/Form/locallang_tabs.xlf:general,
                hidden, 
                role_value, 
                be_group, 
                note',
        ],
    ],
];