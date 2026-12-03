<?php declare(strict_types=1);

/**
 * ext_tables.php is not always included in the global scope of the frontend context.
 *
 * This file is only included when :
 * - a TYPO3 Backend or CLI request is happening
 * - or the TYPO3 Frontend is called and a valid Backend User is authenticated
 *
 * This file usually gets included later within the request and after TCA information is loaded, and a backend user is authenticated.
 * In many cases, the file ext_tables.php is no longer needed, since TCA definitions must be placed in files located at
 * Configuration/TCA/[https://docs.typo3.org/m/typo3/reference-coreapi/12.4/en-us/ExtensionArchitecture/FileStructure/Configuration/TCA/Index.html#extension-configuration-tca].
 *
 * Should Not Be Used For :
 * - TCA configurations for new tables. They should go in Configuration/TCA/sometable.php[https://docs.typo3.org/m/typo3/reference-coreapi/12.4/en-us/ExtensionArchitecture/FileStructure/Configuration/TCA/Index.html#extension-configuration-tca].
 * - TCA overrides of existing tables. They should go in Configuration/TCA/Overrides/somefile.php[https://docs.typo3.org/m/typo3/reference-coreapi/12.4/en-us/ExtensionArchitecture/FileStructure/Configuration/TCA/Index.html#extension-configuration-tca-overrides].
 * - calling ExtensionManagementUtility::addToInsertRecords() as this might break the frontend. They should go in Configuration/TCA/Overrides/somefile.php.
 * - calling ExtensionManagementUtility::addStaticFile() as this might break the frontend. They should go in Configuration/TCA/Overrides/sys_template.php
 * - Adding table options via ExtensionManagementUtility::allowTableOnStandardPages() Example[https://docs.typo3.org/m/typo3/reference-coreapi/12.4/en-us/ExtensionArchitecture/FileStructure/ExtTables.html#extension-configuration-files-allow-table-standard]
 *
 * Should Be Used For :
 * These are the typical functions that should be placed inside ext_tables.php
 * - Registering a scheduler tasks: Registering a scheduler task[https://docs.typo3.org/m/typo3/reference-coreapi/12.4/en-us/ExtensionArchitecture/FileStructure/ExtTables.html#extension-configuration-files-scheduler]
 * - Registration of custom page types[https://docs.typo3.org/m/typo3/reference-coreapi/12.4/en-us/ApiOverview/PageTypes/CreateNewPageType.html#page-types-example]
 * - Extending the Backend user settings[https://docs.typo3.org/m/typo3/reference-coreapi/12.4/en-us/Configuration/UserSettingsConfiguration/Extending.html#user-settings-extending]
 */

use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings as BackendExtensionSettings;
use Lex\Entra\Identity\Extension;
use Lex\Entra\Identity\UserSettings\Renderer\EntraStatusRenderer;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Information\Typo3Version;
use TYPO3\CMS\Core\Utility\ArrayUtility;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

defined('TYPO3') or die();

// Encapsulate all locally defined variables
(function (string $extensionKey) {

    $version = GeneralUtility::makeInstance(Typo3Version::class);
    $majorVersion = $version->getMajorVersion(); // Returns 13 or 14 (int)

    if($majorVersion === 13) {

        //ExtensionManagementUtility::allowTableOnStandardPages('tx_lexentraidentity_role_group_map');

        $lll = 'LLL:EXT:' . $extensionKey . '/Resources/Private/Language/locallang.xlf:user_settings';

        $columns = [
            'lexEntraIdentityStatusBox' => [
                'type' => 'user',
                'label' => $lll . '.lexEntraIdentityStatusBox.label',
                'userFunc' => EntraStatusRenderer::class . '->render',
            ],
            'lexEntraIdentityLink' => [
                'type' => 'button',
                'label' => $lll . '.lexEntraIdentityLink.label',
                'buttonlabel' => $lll . '.lexEntraIdentityLink.buttonLabel',
                'clickData' => [
                    'eventName' => 'setup:lexEntraIdentity:link',
                ],
            ],
            'lexEntraIdentityResync' => [
                'type' => 'button',
                'label' => $lll . '.lexEntraIdentityResync.label',
                'buttonlabel' => $lll . '.lexEntraIdentityResync.buttonLabel',
                'clickData' => [
                    'eventName' => 'setup:lexEntraIdentity:resync',
                ],
            ],
            'lexEntraIdentityUnlink' => [
                'type' => 'button',
                'label' => $lll . '.lexEntraIdentityUnlink.label',
                'buttonlabel' => $lll . '.lexEntraIdentityUnlink.buttonLabel',
                'confirm' => true,
                'confirmData' => [
                    'message' => $lll . '.lexEntraIdentityUnlink.confirmMessage',
                    'eventName' => 'setup:lexEntraIdentity:unlinkConfirmed',
                ],
            ],
        ];

        $backendExtensionSettings = GeneralUtility::makeInstance(BackendExtensionSettings::class);

        if($backendExtensionSettings->hideUnlinkButtonToNonAdmins()) {
            $columns['lexEntraIdentityUnlink']['access'] = 'admin';
        }

        ArrayUtility::mergeRecursiveWithOverrule(
            $GLOBALS['TYPO3_USER_SETTINGS']['columns'],
            $columns
        );

        // Positionnement (après email)
        ExtensionManagementUtility::addFieldsToUserSettings(
            '--div--;' . $lll . '.lexEntraIdentity.div.title,
        lexEntraIdentityStatusBox,
        lexEntraIdentityLink,
        lexEntraIdentityResync,
        lexEntraIdentityUnlink',
        );
    }

})(Extension::KEY);