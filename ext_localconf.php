<?php declare(strict_types=1);

/**
 * ext_localconf.php is always included in global scope of the script, in the frontend, backend and CLI context.
 *
 * It should contain additional configuration of $GLOBALS['TYPO3_CONF_VARS'].
 *
 * This file contains hook definitions and plugin configuration. It must not contain a PHP encoding declaration.
 *
 * All ext_localconf.php files of loaded extensions are included right after the files config/system/settings.php and
 * config/system/additional.php during TYPO3 bootstrap[https://docs.typo3.org/m/typo3/reference-coreapi/12.4/en-us/ExtensionArchitecture/FileStructure/ExtLocalconf.html#:~:text=php%20during%20TYPO3-,bootstrap,-.].
 *
 * Pay attention to the rules for the contents of these files. For more details, see the section below[https://docs.typo3.org/m/typo3/reference-coreapi/12.4/en-us/ExtensionArchitecture/FileStructure/Configuration/Index.html#extension-configuration-files].
 *
 * Should Not Be Used For :
 * While you can put functions and classes into ext_localconf.php, it considered bad practice because such classes and
 * functions would always be loaded. Move such functionality to services or utility classes instead.
 * Registering hooks[https://docs.typo3.org/m/typo3/reference-coreapi/12.4/en-us/ApiOverview/Events/Concept/Index.html#hooks-concept],
 * XCLASSes[https://docs.typo3.org/m/typo3/reference-coreapi/12.4/en-us/ApiOverview/Xclasses/Index.html#xclasses] or any
 * simple array assignments to $GLOBALS['TYPO3_CONF_VARS'] options will not work for the following:
 * - class loader
 * - package manager
 * - cache manager
 * - configuration manager
 * - log manager (= Logging Framework[https://docs.typo3.org/m/typo3/reference-coreapi/12.4/en-us/ApiOverview/Logging/Index.html#logging])
 * - time zone
 * - memory limit
 * - locales
 * - stream wrapper
 * - error handler[https://docs.typo3.org/m/typo3/reference-coreapi/12.4/en-us/ApiOverview/ErrorAndExceptionHandling/Extending/Index.html#error-handling-extending]
 * - Icon registration. Icons should be registered in Icons.php[https://docs.typo3.org/m/typo3/reference-coreapi/12.4/en-us/ExtensionArchitecture/FileStructure/Configuration/Icons.html#extension-configuration-icons-php].
 *
 * This would not work because the extension files ext_localconf.php are included (loadTypo3LoadedExtAndExtLocalconf)
 * after the creation of the mentioned objects in the Bootstrap[https://docs.typo3.org/m/typo3/reference-coreapi/12.4/en-us/ApiOverview/RequestLifeCycle/Bootstrapping.html#bootstrapping] class.
 *
 * In most cases, these assignments should be placed in config/system/additional.php.
 *
 *
 * Should be used for :
 * These are the typical functions that extension authors should place within file:ext_localconf.php
 * - Registering hooks, XCLASSes or any simple array assignments to $GLOBALS['TYPO3_CONF_VARS'] options
 * - Registering additional Request Handlers within the Bootstrap[https://docs.typo3.org/m/typo3/reference-coreapi/12.4/en-us/ApiOverview/RequestLifeCycle/Bootstrapping.html#bootstrapping]
 * - Adding default TypoScript via \TYPO3\CMS\Core\Utility\ExtensionManagementUtility APIs
 * - Registering Scheduler Tasks
 * - Adding reports to the reports module
 * - Registering Services via the Service API[https://docs.typo3.org/m/typo3/reference-coreapi/12.4/en-us/ApiOverview/Services/Developer/ServiceApi.html#services-developer-service-api]
 */

// Prevent Script from being called directly
defined('TYPO3') or die();

use TYPO3\CMS\Core\Authentication\AuthenticationService as DefaultAuthenticationService;
use Lex\Entra\Identity\Authentication\BackendAuthenticationService;
use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings as BackendExtensionSettings;
use Lex\Entra\Identity\Extension;
use Lex\Entra\Identity\Form\Element\BackendUserIdentityElement;
use Lex\Entra\Identity\Form\Element\UserSettings\ButtonElement as UserSettingsButtonElement;
use Lex\Entra\Identity\Form\Element\UserSettings\EntraStatusElement as UserSettingsEntraStatusElement;
use Lex\Entra\Identity\LoginProvider\MicrosoftEntraLoginProvider;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

// Encapsulate all locally defined variables
(function () {

    // TYPO3 v14+: FormEngine elements used by the backend user settings (see Configuration/TCA/Overrides/090_be_users.php).
    // Registered unconditionally because the user settings TCA is not conditional either.
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1772611101] = [
        'nodeName' => UserSettingsEntraStatusElement::RENDER_TYPE,
        'priority' => 40,
        'class' => UserSettingsEntraStatusElement::class,
    ];
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1772611102] = [
        'nodeName' => UserSettingsButtonElement::RENDER_TYPE,
        'priority' => 40,
        'class' => UserSettingsButtonElement::class,
    ];

    $backendExtensionSettings = GeneralUtility::makeInstance(BackendExtensionSettings::class);

    if($backendExtensionSettings instanceof BackendExtensionSettings && $backendExtensionSettings->isEnabled()) {

        $GLOBALS['TYPO3_CONF_VARS']['SYS']['formEngine']['nodeRegistry'][1772611100] = [
            'nodeName' => 'lexEntraIdentity',
            'priority' => 40,
            'class' => BackendUserIdentityElement::class,
        ];

        if ($backendExtensionSettings->isLoginEnabled()) {

            // Important to set this to true since we want to force TYPO3 to initiate the OAuth process whenever there is no active session
            // TODO: Activate this only if both backend or frontend are enabled
            $GLOBALS['TYPO3_CONF_VARS']['SVCONF']['auth']['setup']['BE_fetchUserIfNoSession'] = true;

            // Exclude redirect_url parameters from cacheHash calculation
            $GLOBALS['TYPO3_CONF_VARS']['FE']['cacheHash']['excludedParameters'] = array_merge(
                $GLOBALS['TYPO3_CONF_VARS']['FE']['cacheHash']['excludedParameters'],
                ['redirect_url']
            );

            ExtensionManagementUtility::addService(
                Extension::KEY,
                'auth',
                BackendAuthenticationService::class,
                [
                    'title' => 'Microsoft Entra Authentication',
                    'description' => 'Microsoft Entra authentication for backend users',
                    'subtype' => 'getUserBE,authUserBE,processLoginDataBE',
                    'available' => true,
                    'priority' => 75,
                    'quality' => 50,
                    'os' => '',
                    'exec' => '',
                    'className' => BackendAuthenticationService::class
                ]
            );

            $GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['backend']['loginProviders'][Extension::LOGIN_PROVIDER] = [
                'provider' => MicrosoftEntraLoginProvider::class,
                'sorting' => 55,
                'iconIdentifier' => 'actions-key',
                'label' => 'LLL:EXT:' . Extension::KEY. '/Resources/Private/Language/locallang.xlf:login.link'
            ];

            if($backendExtensionSettings->isDefaultLoginDisabled()) {
                // Disable the default TYPO3 login form (provider)
                unset($GLOBALS['TYPO3_CONF_VARS']['EXTCONF']['backend']['loginProviders'][Extension::DEFAULT_TYPO3_LOGIN_PROVIDER]);

                // Disable the default Backend login process so nobody can post any username/password request
                // The DefaultAuthenticationService is registered very early by the system extension core (typo3/cms-core/ext_localconf.php).
                // So, when lex_entra_identity executes, ExtensionManagementUtility::addService() has already been called.
                // Modifying $GLOBALS['TYPO3_CONF_VARS']['T3_SERVICES'] after the fact has no further effect on
                // $GLOBALS['T3_SERVICES']. So we need to modify both $GLOBALS['TYPO3_CONF_VARS']['T3_SERVICES'] and $GLOBALS['T3_SERVICES'].
                $serviceKey = DefaultAuthenticationService::class;
                $currentSubtypesString = $GLOBALS['T3_SERVICES']['auth'][$serviceKey]['subtype'] ?? '';
                if ($currentSubtypesString !== '') {
                    $currentSubtypes = GeneralUtility::trimExplode(',', $currentSubtypesString, true);

                    $frontendOnlySubtypes = array_filter(
                        $currentSubtypes,
                        static fn(string $subtype): bool => !str_ends_with($subtype, 'BE')
                    );

                    $newSubtypes = implode(',', $frontendOnlySubtypes);

                    // Effective update of the already registered service
                    $GLOBALS['T3_SERVICES']['auth'][$serviceKey]['subtype'] = $newSubtypes;
                    // Trace in TYPO3_CONF_VARS too
                    $GLOBALS['TYPO3_CONF_VARS']['T3_SERVICES']['auth'][$serviceKey]['subtype'] = $newSubtypes;
                }

                // Disable backend password recovery
                $GLOBALS['TYPO3_CONF_VARS']['BE']['passwordReset'] = 0;
            }
        }
    }

})();