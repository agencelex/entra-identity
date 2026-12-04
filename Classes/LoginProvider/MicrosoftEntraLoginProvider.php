<?php declare(strict_types=1);

namespace Lex\Entra\Identity\LoginProvider;

use Lex\Entra\Identity\Extension;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Backend\Controller\LoginController;
use TYPO3\CMS\Backend\LoginProvider\LoginProviderInterface;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationExtensionNotConfiguredException;
use TYPO3\CMS\Core\Configuration\Exception\ExtensionConfigurationPathDoesNotExistException;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Fluid\View\FluidViewAdapter;
use TYPO3\CMS\Fluid\View\StandaloneView;
use TYPO3\CMS\Core\View\ViewInterface;

#[Autoconfigure(public: true)]
final readonly class MicrosoftEntraLoginProvider implements LoginProviderInterface
{
    public function __construct(
        //private PageRenderer $pageRenderer,
        private ExtensionConfiguration $extensionConfiguration
    ) {}

    /**
     * Required by LoginProviderInterface in TYPO3 v13 (never called if modifyView exists)
     *
     * @phpstan-ignore class.notFound
     */
    public function render(StandaloneView $view, PageRenderer $pageRenderer, LoginController $loginController): void
    {
        throw new \RuntimeException('Method render() is deprecated and replaced by modifyView() in TYPO3 v13.3+.', 1724768908);
    }

    /**
     * Interface to render the backend login view.
     * See UsernamePasswordLoginProvider on how this can be used.
     *
     * @param ServerRequestInterface $request
     * @param ViewInterface $view
     * @return string Template file to render
     * @throws ExtensionConfigurationExtensionNotConfiguredException
     * @throws ExtensionConfigurationPathDoesNotExistException
     */
    public function modifyView(ServerRequestInterface $request, ViewInterface $view): string
    {
        $extensionConfiguration = $this->extensionConfiguration->get(Extension::KEY);

        if ($view instanceof FluidViewAdapter) {
            $templatePaths = $view->getRenderingContext()->getTemplatePaths();

            $templatePaths->setTemplateRootPaths(
                array_merge(
                    $templatePaths->getTemplateRootPaths(),
                    [ 'EXT:' . Extension::KEY. '/Resources/Private/Templates/Backend/'],
                    $extensionConfiguration['view']['templateRootPaths'] ?? []
                )
            );

            $templatePaths->setPartialRootPaths(
                array_merge(
                    $templatePaths->getPartialRootPaths(),
                    [ 'EXT:' . Extension::KEY. '/Resources/Private/Partials/Backend/'],
                    $extensionConfiguration['view']['partialRootPaths'] ?? []
                )
            );

            $templatePaths->setLayoutRootPaths(
                array_merge(
                    $templatePaths->getLayoutRootPaths(),
                    [ 'EXT:' . Extension::KEY. '/Resources/Private/Layouts/Backend/'],
                    $extensionConfiguration['view']['layoutRootPaths'] ?? []
                )
            );
        }

        return $extensionConfiguration['view']['template'] ?? 'MicrosoftEntraLogin';
    }
}