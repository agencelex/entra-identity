<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Middleware\Backend;

use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings;
use Lex\Entra\Identity\Extension;
use Lex\Entra\Identity\Http\RequestType;
use Lex\Entra\Identity\Session\SessionManager;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use TYPO3\CMS\Backend\Routing\RouteRedirect;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Context\Context;
use TYPO3\CMS\Core\Http\RedirectResponse;

readonly class RedirectToIntendedMiddleware implements MiddlewareInterface
{
    protected array $extensionConfiguration;

    public function __construct(
        protected ExtensionSettings      $extensionSettings,
        protected UriBuilder     $uriBuilder,
        protected Context        $context,
        protected SessionManager $sessionManager
    ){}

    /**
     * @inheritDoc
     */
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        // Do not this redirection if the LEX Identity & Access is disabled for the Backend
        if(!$this->extensionSettings->isEnabled()) {
            return $handler->handle($request);
        }

        // Do not this redirection if the Login feature is disabled for the Backend
        if(!$this->extensionSettings->isLoginEnabled()) {
            return $handler->handle($request);
        }

        // Do not enforce this redirection if it's not a backend request
        if (!RequestType::isBackend($request)) {
            return $handler->handle($request);
        }

        // Do not enforce this redirection if the backend user is already logged in
        if(!$this->context->getAspect('backend.user')->isLoggedIn()) {
            return $handler->handle($request);
        }

        // Do not enforce this redirection if it's not a request to view the login page
        if (strtoupper($request->getMethod()) !== 'GET' || !$this->isLoginRoute($request)) {
            return $handler->handle($request);
        }

        $redirect = $this->sessionManager->getSessionData('redirect', $request);
        if(!$redirect) {
            return $handler->handle($request);
        }

        $redirectParams = $this->sessionManager->getSessionData('redirectParams') ?? [];
        $uri = $this->uriBuilder->buildUriWithRedirect('main', [], RouteRedirect::create($redirect, $redirectParams));

        $this->resetRedirect($request);

        return new RedirectResponse($uri);
    }

    protected function isLoginRoute(ServerRequestInterface $request): bool
    {
        return ($request->getAttribute('routing')->getRouteName() === 'login') || str_ends_with(rtrim($request->getUri()->getPath(), '/'), '/login');
    }

    protected function resetRedirect(ServerRequestInterface $request): void
    {
        $this->sessionManager->setAndSaveSessionData('redirect', null);
        $this->sessionManager->setAndSaveSessionData('redirectParams', []);
    }
}