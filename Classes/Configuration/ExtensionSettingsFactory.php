<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Configuration;

use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings as BackendExtensionSettings;
use Lex\Entra\Identity\Configuration\Frontend\ExtensionSettings as FrontendExtensionSettings;
use Lex\Entra\Identity\Extension;
use Lex\Entra\Identity\Http\RequestType;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use TYPO3\CMS\Core\Core\Environment;

#[Autoconfigure(public: true)]
class ExtensionSettingsFactory implements LoggerAwareInterface
{
    use LoggerAwareTrait;

    public function __construct(
        #[Autowire(expression: 'service("extension-configuration").get("' . Extension::KEY . '")')]
        protected array $extensionConfiguration
    ){}

    public function make(): BackendExtensionSettings|FrontendExtensionSettings
    {
        // 1. Console Context (CLI / Scheduled Tasks) -> Backend by default
        if (Environment::isCli()) {
            return new BackendExtensionSettings($this->extensionConfiguration);
        }

        // 2. Web context with initialized request: frontend requests get the frontend settings,
        // backend and install tool requests get the backend settings (identical on TYPO3 13 and 14)
        $request = $this->getRequest();
        if ($request) {
            $class = RequestType::isBackendContext($request) ? BackendExtensionSettings::class : FrontendExtensionSettings::class;

            return new $class($this->extensionConfiguration);
        }

        // 3. SECURITY FALLBACK (Early Bootstrap / ext_localconf.php):
        // Retrieve the configured Backend URI in TYPO3 13 (default value: '/typo3')
        $backendEntryPoint = $GLOBALS['TYPO3_CONF_VARS']['BE']['entryPoint'] ?? '/typo3'; //

        // Extraction of the current request received by the Web server
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';

        // Detection: if the requested URI contains the custom Backend entry point, we switch to Backend
        $isBackendUrl = str_contains($requestUri, (string)$backendEntryPoint);

        $class = $isBackendUrl ? BackendExtensionSettings::class : FrontendExtensionSettings::class;

        return new $class($this->extensionConfiguration);
    }

    protected function getRequest(): ?ServerRequestInterface
    {
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;

        return $request instanceof ServerRequestInterface ? $request : null;
    }
}