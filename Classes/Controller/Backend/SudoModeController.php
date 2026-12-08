<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Controller\Backend;

use Lex\Entra\Identity\Security\SudoMode\SudoModeAuditLogger;
use Lex\Entra\Identity\Security\SudoMode\SudoModeAuthenticationService;
use Lex\Entra\Identity\Security\SudoMode\SudoModeDeniedException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Symfony\Component\DependencyInjection\Attribute\Autoconfigure;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Security\ContentSecurityPolicy\ConsumableNonce;
use TYPO3\CMS\Core\Security\ContentSecurityPolicy\Directive;

#[Autoconfigure(public: true)]
final readonly class SudoModeController
{
    public function __construct(
        private SudoModeAuthenticationService $sudo,
        private UriBuilder $uriBuilder,
        private SudoModeAuditLogger $audit,
    ) {}

    public function start(ServerRequestInterface $request): ResponseInterface
    {
        if ($request->getMethod() !== 'POST') {
            return new JsonResponse([], 405);
        }
        $body = $request->getParsedBody();
        try {
            $claim = is_array($body) && is_string($body['claim'] ?? null) ? $body['claim'] : '';
            $callback = (string)$this->uriBuilder->buildUriFromRoute('lex_entra_identity_sudo_callback', [], UriBuilder::ABSOLUTE_URL);
            if (!str_starts_with($callback, 'https://')) {
                $this->audit->denied('start_denied', new SudoModeDeniedException('https_required'));
                throw new \RuntimeException('HTTPS is required for Microsoft Sudo.');
            }
            return $this->json($this->sudo->start($claim, $callback));
        } catch (\Throwable) {
            return $this->json(['error' => 'sudoDenied'], 403);
        }
    }

    public function finish(ServerRequestInterface $request): ResponseInterface
    {
        if ($request->getMethod() !== 'POST') {
            return new JsonResponse([], 405);
        }
        $body = $request->getParsedBody();
        try {
            $state = is_array($body) && is_string($body['state'] ?? null) ? $body['state'] : '';
            $code = is_array($body) && is_string($body['code'] ?? null) ? $body['code'] : '';
            return $this->json(['proof' => $this->sudo->finish($state, $code)]);
        } catch (\Throwable) {
            return $this->json(['error' => 'sudoDenied'], 403);
        }
    }

    /** Public landing page only. No session authority and no token exchange at this endpoint. */
    public function callback(ServerRequestInterface $request): ResponseInterface
    {
        $query = $request->getQueryParams();
        $state = is_string($query['state'] ?? null) && preg_match('/\\A[a-f0-9]{64}\\z/D', $query['state']) === 1 ? $query['state'] : '';
        $code = is_string($query['code'] ?? null) ? $query['code'] : '';
        $success = $request->getMethod() === 'GET' && !isset($query['error'])
            && $state !== '' && $code !== '' && strlen($code) <= 16384;

        $payload = json_encode([
            'type' => 'lex-entra-sudo-callback',
            'state' => $state,
            'code' => $success ? $code : ''
        ], JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_QUOT | JSON_HEX_APOS);

        $nonce = $request->getAttribute('nonce');
        $value = $nonce instanceof ConsumableNonce ? $nonce->consumeInline(Directive::ScriptSrcElem) : '';
        $attribute = htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        // The opener submits the one-time authorization code to the authenticated TYPO3 route.
        // This also works when the cross-site callback does not carry the SameSite backend cookie.
        $html = '<!doctype html><html><head><meta charset="utf-8"><title>Microsoft Entra</title></head><body>'
            . '<script nonce="' . $attribute . '">history.replaceState(null,"",location.pathname);'
            . 'if(window.opener){window.opener.postMessage(' . $payload . ',location.origin);window.close();}</script></body></html>';
        return (new HtmlResponse($html))->withHeader('Cache-Control', 'no-store')->withHeader('Referrer-Policy', 'no-referrer');
    }

    /** @param array<string,mixed> $data */
    private function json(array $data, int $status = 200): ResponseInterface
    {
        return (new JsonResponse($data, $status))->withHeader('Cache-Control', 'no-store');
    }
}
