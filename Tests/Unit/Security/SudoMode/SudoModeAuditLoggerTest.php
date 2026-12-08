<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Tests\Unit\Security\SudoMode;

use Lex\Entra\Identity\Security\SudoMode\SudoModeAuditLogger;
use Lex\Entra\Identity\Security\SudoMode\SudoModeDeniedException;
use Lex\Entra\Identity\Tests\Unit\Security\SudoMode\Support\RecordingLogger;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Psr\Log\LogLevel;

final class SudoModeAuditLoggerTest extends TestCase
{
    public function testOnlyAllowlistedContextIsWritten(): void
    {
        $logger = new RecordingLogger();
        (new SudoModeAuditLogger($logger))->record('finish_denied', LogLevel::WARNING, [
            'be_user' => 7, 'reason' => 'roles_changed',
            'code' => 'authorization-code', 'proof' => 'lex-entra-sudo:abc', 'state' => 'state-value',
            'verifier' => 'pkce', 'nonce' => 'n', 'id_token' => 'jwt', 'nested' => ['x' => 'y'],
        ]);
        self::assertCount(1, $logger->records);
        $context = $logger->records[0]['context'];
        self::assertSame('finish_denied', $context['event']);
        self::assertSame('7', $context['be_user']);
        self::assertSame('roles_changed', $context['reason']);
        foreach (['code', 'proof', 'state', 'verifier', 'nonce', 'id_token', 'nested'] as $forbidden) {
            self::assertArrayNotHasKey($forbidden, $context);
        }
        self::assertStringNotContainsString('authorization-code', json_encode($logger->records, JSON_THROW_ON_ERROR));
    }

    public function testControlCharactersAreStrippedAndLengthIsBounded(): void
    {
        $logger = new RecordingLogger();
        (new SudoModeAuditLogger($logger))->record('start_denied', LogLevel::WARNING, [
            'reason' => "line1\nforged: line2\r\x00" . str_repeat('a', 500),
        ]);
        $reason = $logger->records[0]['context']['reason'];
        self::assertStringNotContainsString("\n", $reason);
        self::assertStringNotContainsString("\r", $reason);
        self::assertLessThanOrEqual(128, mb_strlen($reason));
    }

    public function testExpectedRefusalIsAWarningWithItsReason(): void
    {
        $logger = new RecordingLogger();
        (new SudoModeAuditLogger($logger))->denied('verify_denied', new SudoModeDeniedException('proof_unknown_or_expired'), ['be_user' => 7]);
        self::assertSame(LogLevel::WARNING, $logger->records[0]['level']);
        self::assertSame('proof_unknown_or_expired', $logger->records[0]['context']['reason']);
    }

    public function testUnexpectedFailureIsAnErrorWithClassNameButNeverMessage(): void
    {
        $logger = new RecordingLogger();
        (new SudoModeAuditLogger($logger))->denied('finish_denied', new \LogicException('secret-token-value'));
        self::assertSame(LogLevel::ERROR, $logger->records[0]['level']);
        self::assertSame('internal_error', $logger->records[0]['context']['reason']);
        self::assertSame(\LogicException::class, $logger->records[0]['context']['exception']);
        self::assertStringNotContainsString('secret-token-value', json_encode($logger->records, JSON_THROW_ON_ERROR));
    }

    public function testLoggingFailureNeverPropagates(): void
    {
        $logger = $this->createMock(LoggerInterface::class);
        $logger->method('log')->willThrowException(new \RuntimeException('log backend down'));
        (new SudoModeAuditLogger($logger))->record('start_succeeded', LogLevel::INFO, ['be_user' => 7]);
        $this->addToAssertionCount(1);
    }
}
