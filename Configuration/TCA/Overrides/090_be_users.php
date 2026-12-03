<?php declare(strict_types=1);

use Lex\Entra\Identity\Extension;
use Lex\Entra\Identity\Form\Element\UserSettings\ButtonElement;
use Lex\Entra\Identity\Form\Element\UserSettings\EntraStatusElement;
use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

defined('TYPO3') or die();

(static function () {
    $extensionKey = Extension::KEY;
    $table = 'be_users';
    $columns = 'tx_lex_entra_identity_identifier';
    $lll = 'LLL:EXT:' . $extensionKey . '/Resources/Private/Language/locallang_db.xlf:' . $columns;

    ExtensionManagementUtility::addTCAcolumns($table, [
        'tx_lex_entra_identity_identifier' => [
            'exclude' => true,
            'label' => $lll . '.' . $table . '.identifier.formlabel',
            'config' => [
                'type' => 'input',
                'size' => 40,
                'eval' => 'trim',
                'readOnly' => true,
            ],
        ],
        'tx_lex_entra_identity_identity' => [
            'exclude' => true,
            'label' => $lll . '.' . $table . '.identity.formlabel',
            'config' => [
                'type' => 'user',
                'renderType' => 'lexEntraIdentity',
            ],
        ],
        'tx_lex_entra_identity_linked_at' => [
            'exclude' => true,
            'label' => $lll . '.' . $table . '.linked_at.formlabel',
            'config' => [
                'type' => 'datetime',
                'readOnly' => true,
            ],
        ],
        'tx_lex_entra_identity_last_sync_at' => [
            'exclude' => true,
            'label' => $lll . '.' . $table . '.last_sync_at.formlabel',
            'config' => [
                'type' => 'datetime',
                'readOnly' => true,
            ],
        ],
        'tx_lex_entra_identity_last_seen_at' => [
            'exclude' => true,
            'label' => 'Microsoft Entra: Last seen in application assignments',
            'config' => ['type' => 'datetime', 'readOnly' => true],
        ],
        'tx_lex_entra_identity_disabled_reason' => [
            'exclude' => true,
            'label' => 'Microsoft Entra: Managed disable reason',
            'config' => ['type' => 'input', 'readOnly' => true, 'size' => 40],
        ],
        'tx_lex_entra_identity_last_sync_ok' => [
            'exclude' => true,
            'label' => $lll . '.' . $table . '.last_sync_ok.formlabel',
            'config' => [
                'type' => 'check',
                'readOnly' => true,
            ],
        ],
        'tx_lex_entra_identity_last_sync_message' => [
            'exclude' => true,
            'label' => $lll . '.' . $table . '.last_sync_message.formlabel',
            'config' => [
                'type' => 'input',
                'readOnly' => true,
                'size' => 60,
                'eval' => 'trim',
            ],
        ],
        'tx_lex_entra_identity_last_roles' => [
            'exclude' => true,
            'label' => $lll . '.' . $table . '.last_roles.formlabel',
            'config' => [
                'type' => 'text',
                'readOnly' => true,
                'rows' => 5,
            ],
        ],
    ]);

    // Affichage dans la fiche BE user (onglet "Access" ou "Extended" selon tes préférences)
    ExtensionManagementUtility::addToAllTCAtypes(
        $table,
        '
        --div--;' . $lll . '.' . $table . '.tabs.microsoft_entra.label,
            tx_lex_entra_identity_identity,
            tx_lex_entra_identity_linked_at,
            tx_lex_entra_identity_last_sync_at,
            tx_lex_entra_identity_last_seen_at,
            tx_lex_entra_identity_disabled_reason,
            tx_lex_entra_identity_last_sync_ok,
            tx_lex_entra_identity_last_sync_message,
            tx_lex_entra_identity_last_roles',
        '',
        'after:avatar'
    );

    $version = GeneralUtility::makeInstance(Typo3Version::class);
    $majorVersion = $version->getMajorVersion(); // Returns 13 or 14 (int)

    /**
     * Backend user settings ("User settings" module)
     *
     * TYPO3 v13 : see ext_tables.php ($GLOBALS['TYPO3_USER_SETTINGS'] + addFieldsToUserSettings())
     * TYPO3 v14+: user settings are TCA in $GLOBALS['TCA']['be_users']['columns']['user_settings'] and the
     *             module is rendered by FormEngine. The legacy "userFunc" and "button" fields have no core
     *             FormEngine element, so dedicated render types are used (registered in ext_localconf.php).
     */
    if($majorVersion >= 14) {
        $userSettingsLll = 'LLL:EXT:' . $extensionKey . '/Resources/Private/Language/locallang.xlf:user_settings';

        // Own tab, appended at the end (same as addFieldsToUserSettings() without position in v13)
        $GLOBALS['TCA'][$table]['columns']['user_settings']['showitem'] = trim(
            ($GLOBALS['TCA'][$table]['columns']['user_settings']['showitem'] ?? '') . ',
            --div--;' . $userSettingsLll . '.lexEntraIdentity.div.title',
            ", \t\n\r\0\x0B"
        );

        ExtensionManagementUtility::addUserSetting(
            'lexEntraIdentityStatusBox',
            [
                'label' => $userSettingsLll . '.lexEntraIdentityStatusBox.label',
                'config' => [
                    'type' => 'user',
                    'renderType' => EntraStatusElement::RENDER_TYPE,
                ],
            ]
        );

        ExtensionManagementUtility::addUserSetting(
            'lexEntraIdentityLink',
            [
                'label' => $userSettingsLll . '.lexEntraIdentityLink.label',
                'config' => [
                    // "button" keeps the field out of the stored user settings (uc)
                    'type' => 'button',
                    'renderType' => ButtonElement::RENDER_TYPE,
                    'buttonLabel' => $userSettingsLll . '.lexEntraIdentityLink.buttonLabel',
                    'clickData' => [
                        'eventName' => 'setup:lexEntraIdentity:link',
                    ],
                ],
            ],
            'after:lexEntraIdentityStatusBox'
        );

        ExtensionManagementUtility::addUserSetting(
            'lexEntraIdentityResync',
            [
                'label' => $userSettingsLll . '.lexEntraIdentityResync.label',
                'config' => [
                    'type' => 'button',
                    'renderType' => ButtonElement::RENDER_TYPE,
                    'buttonLabel' => $userSettingsLll . '.lexEntraIdentityResync.buttonLabel',
                    'clickData' => [
                        'eventName' => 'setup:lexEntraIdentity:resync',
                    ],
                ],
            ],
            'after:lexEntraIdentityLink'
        );

        ExtensionManagementUtility::addUserSetting(
            'lexEntraIdentityUnlink',
            [
                'label' => $userSettingsLll . '.lexEntraIdentityUnlink.label',
                'config' => [
                    'type' => 'button',
                    'renderType' => ButtonElement::RENDER_TYPE,
                    'buttonLabel' => $userSettingsLll . '.lexEntraIdentityUnlink.buttonLabel',
                    'confirm' => true,
                    'confirmData' => [
                        'message' => $userSettingsLll . '.lexEntraIdentityUnlink.confirmMessage',
                        'eventName' => 'setup:lexEntraIdentity:unlinkConfirmed',
                    ],
                    // v13 equivalent: 'access' => 'admin' when hideUnlinkButtonToNonAdmins() is enabled.
                    // Evaluated at render time (TCA is cached and must not depend on extension settings).
                    'adminOnlyWhenUnlinkHiddenToNonAdmins' => true,
                ],
            ],
            'after:lexEntraIdentityResync'
        );
    }

})();