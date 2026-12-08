<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Security\SudoMode;

use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;
use Throwable;
use TYPO3\CMS\Core\Http\NormalizedParams;

/**
 * Security audit trail of the Sudo Mode integration (PSR-3, channel of this class).
 *
 * Only an allowlist of short context keys is ever written. Authorization codes, proofs, state values,
 * PKCE verifiers, nonces, ID tokens and exception messages are never logged. A logging failure can
 * never change the outcome of an authentication decision.
 *
 * Route the channel with $GLOBALS['TYPO3_CONF_VARS']['LOG']['Lex']['Entra']['Identity'].
 */
final readonly class SudoModeAuditLogger
{
    private const ALLOWED_KEYS = [
        'be_user', 'tenant_id', 'object_id', 'policy', 'reason', 'exception', 'origin_state', 'fallback_policy',
    ];
    private const MAX_VALUE_LENGTH = 128;

    public function __construct(private LoggerInterface $logger) {}

    /** @param array<string, mixed> $context */
    public function record(string $event, string $level, array $context = []): void
    {
        try {
            $clean = ['event' => $event];
            foreach (self::ALLOWED_KEYS as $key) {
                if (isset($context[$key]) && is_scalar($context[$key])) {
                    $clean[$key] = $this->sanitize((string)$context[$key]);
                }
            }
            $remote = $this->remoteAddress();
            if ($remote !== '') {
                $clean['remote_addr'] = $remote;
            }
            $this->logger->log($level, 'Sudo Mode: ' . $event, $clean);
        } catch (Throwable) {
            // Auditing is best effort and must not affect the authentication outcome.
        }
    }

    /** @param array<string, mixed> $context */
    public function denied(string $event, Throwable $failure, array $context = []): void
    {
        if ($failure instanceof SudoModeDeniedException) {
            $this->record($event, LogLevel::WARNING, $context + ['reason' => $failure->reason]);
            return;
        }
        // Unexpected failure: only the class name is recorded, never the message.
        $this->record($event, LogLevel::ERROR, $context + ['reason' => 'internal_error', 'exception' => $failure::class]);
    }

    private function sanitize(string $value): string
    {
        // Strip control characters (log forging) and bound the length.
        $value = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $value) ?? '';
        return mb_substr(trim($value), 0, self::MAX_VALUE_LENGTH);
    }

    private function remoteAddress(): string
    {
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        if (!$request instanceof ServerRequestInterface) {
            return '';
        }
        $params = $request->getAttribute('normalizedParams');
        return $params instanceof NormalizedParams ? $this->sanitize($params->getRemoteAddress()) : '';
    }
}
