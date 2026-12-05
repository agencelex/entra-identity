<?php declare(strict_types=1);

use Lex\Entra\Identity\Extension;

defined('TYPO3') or die();

$extensionKey = Extension::KEY;
$table = 'tx_lexentraidentity_be_sync_run';
$lll = 'LLL:EXT:' . $extensionKey . '/Resources/Private/Language/locallang_db.xlf:' . $table;
$slugifiedExtensionKey = str_replace('_', '-', $extensionKey); // lex-entra-identity

return [
    'ctrl' => [
        'title' => 'Microsoft Entra synchronization run',
        'label' => 'crdate',
        'label_alt' => 'status,dry_run',
        'label_alt_force' => true,
        'rootLevel' => 1,
        'tstamp' => 'tstamp',
        'crdate' => 'crdate',
        'searchFields' => 'status,details_json',
        'typeicon_classes' => [
            'default' => $slugifiedExtensionKey . '-sync-run',
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => 'status,dry_run,remote_users,managed_local_users,created_users,updated_users,linked_users,disabled_users,reactivated_users,skipped_users,details_json',
        ],
    ],
    'columns' => [
        'status' => ['label' => 'Status', 'config' => ['type' => 'input', 'readOnly' => true]],
        'dry_run' => ['label' => 'Audit mode', 'config' => ['type' => 'check', 'readOnly' => true]],
        'remote_users' => ['label' => 'Remote users', 'config' => ['type' => 'number', 'readOnly' => true]],
        'managed_local_users' => ['label' => 'Managed local users', 'config' => ['type' => 'number', 'readOnly' => true]],
        'created_users' => ['label' => 'Created', 'config' => ['type' => 'number', 'readOnly' => true]],
        'updated_users' => ['label' => 'Updated', 'config' => ['type' => 'number', 'readOnly' => true]],
        'linked_users' => ['label' => 'Linked', 'config' => ['type' => 'number', 'readOnly' => true]],
        'disabled_users' => ['label' => 'Disabled', 'config' => ['type' => 'number', 'readOnly' => true]],
        'reactivated_users' => ['label' => 'Reactivated', 'config' => ['type' => 'number', 'readOnly' => true]],
        'skipped_users' => ['label' => 'Skipped', 'config' => ['type' => 'number', 'readOnly' => true]],
        'details_json' => ['label' => 'Details', 'config' => ['type' => 'text', 'readOnly' => true, 'rows' => 20]],
    ],
];
