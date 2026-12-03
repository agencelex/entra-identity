<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Error;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Controller\ErrorPageController;
use TYPO3\CMS\Core\Error\PageErrorHandler\PageErrorHandlerInterface;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Http\RedirectResponse;
use TYPO3\CMS\Core\LinkHandling\Exception\UnknownLinkHandlerException;
use TYPO3\CMS\Core\LinkHandling\LinkService;
use TYPO3\CMS\Core\Utility\ArrayUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\Page\PageAccessFailureReasons;

class ForbiddenErrorHandler implements PageErrorHandlerInterface
{
    private const int PAGE_ID_LOGIN_FORM = 363;

    protected readonly string $loginTypolink;

    private readonly string $loginRedirectParameter;
    private readonly Context $context;
    private readonly ErrorPageController $errorPageController;

    public function __construct(
        protected readonly int $statusCode,
        protected array $configuration
    )
    {
        ArrayUtility::mergeRecursiveWithOverrule($configuration, [
            // TODO: Replace with $siteSettings[...] or something else
            'loginRedirectTarget' => self::PAGE_ID_LOGIN_FORM,//42 _blank - "My title" &x=y',//'t3://page?uid=' . self::PAGE_ID_LOGIN_FORM,
            'loginRedirectParameter' => 'redirect_url',
        ]);

        $this->context = GeneralUtility::makeInstance(Context::class);
        $this->errorPageController = GeneralUtility::makeInstance(ErrorPageController::class);

        $this->loginTypolink = (string)($configuration['loginRedirectTarget'] ?? '');
        $this->loginRedirectParameter = $configuration['loginRedirectParameter'];
    }

    public function handlePageError(ServerRequestInterface $request, string $message, array $reasons = []): ResponseInterface {
        $this->checkHandlerConfiguration($reasons);

        if ($this->shouldHandleRequest($reasons)) {
            return $this->handleLoginRedirect($request);
        }

        // Show general error message with a 403 HTTP status code
        return $this->getGenericAccessDeniedResponse($message);
    }

    protected function checkHandlerConfiguration(array $reasons): void
    {
        // This class handles only HTTP 403 error
        if ($this->statusCode !== 403) {
            throw new \RuntimeException(sprintf('Invalid HTTP status code %d for LoginRedirect errorhandler', $this->statusCode), 1700813545);
        }

        // If this class should handle the request, a login page or url is required (not a folder or any other king)
        if ($this->shouldHandleRequest($reasons)) {

            $linkDetails = [];
            try {
                $linkDetails = GeneralUtility::makeInstance(LinkService::class)->resolve($this->loginTypolink);
            } catch (UnknownLinkHandlerException) {}

            $linkType = $linkDetails['type'] ?? '';

            if (empty($linkType)) {
                throw new \RuntimeException('An login page or url is must be configured in the extension settings.', 1700813537);
            }

            if (!in_array($linkType, [LinkService::TYPE_PAGE, LinkService::TYPE_URL], true)) {
                throw new \RuntimeException('Only the login target must be either a page or an external url.', 1700817537);
            }
        }
    }

    private function handleLoginRedirect(ServerRequestInterface $request): ResponseInterface
    {
        if (!$this->isLoggedIn()) {

            $queryParams = [
                $this->loginRedirectParameter => (string)$request->getUri()
            ];

            $responseUrl = $this->convertToAbsoluteUrl($request, [
                    'parameter' => $this->loginTypolink,
                    'additionalParams' => '&' . http_build_query($queryParams),
                ]
            );

            if(!empty($responseUrl)) {
                return new RedirectResponse($responseUrl);
            }
        }

        return $this->getGenericAccessDeniedResponse('The requested page was not accessible with the provided credentials');
    }

    protected function shouldHandleRequest(array $reasons): bool
    {
        if (!isset($reasons['code'])) {
            return false;
        }

        $accessDeniedReasons = [
            PageAccessFailureReasons::ACCESS_DENIED_PAGE_NOT_RESOLVED,
            PageAccessFailureReasons::ACCESS_DENIED_SUBSECTION_NOT_RESOLVED,
        ];
        $isAccessDenied = in_array($reasons['code'], $accessDeniedReasons, true);

        return $isAccessDenied || $this->isSimulatedBackendGroup();
    }

    protected function isLoggedIn(): bool
    {
        return $this->context->getPropertyFromAspect('frontend.user', 'isLoggedIn') || $this->isSimulatedBackendGroup();
    }

    protected function isSimulatedBackendGroup(): bool
    {
        if (!$this->context->getPropertyFromAspect('backend.user', 'isLoggedIn')) {
            return false;
        }
        // look for special "any group"
        $groups = $this->context->getPropertyFromAspect('frontend.user', 'groupIds');
        return $groups[1] === -2;
    }

    protected function getGenericAccessDeniedResponse(string $reason): ResponseInterface
    {
        $reason = $reason ? ' Reason: ' . $reason : '';
        $content = $this->errorPageController->errorAction(
            'Page Not Found',
            sprintf('The page did not exist or was inaccessible.%s', $reason),
            0,
            $this->statusCode,
        );

        return new HtmlResponse($content, $this->statusCode);
    }

    protected function convertToAbsoluteUrl(ServerRequestInterface $request, array $linkConfiguration): string
    {
        /** @var ContentObjectRenderer $contentObject */
        $contentObject = GeneralUtility::makeInstance(ContentObjectRenderer::class);
        $contentObject->setRequest($request);

        // Convert the URL to absolute
        return $contentObject->createUrl(array_merge($linkConfiguration, ['forceAbsoluteUrl' => true]));
    }
}