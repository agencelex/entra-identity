<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Tests\Unit\Security\SudoMode\Support;

use Psr\Log\AbstractLogger;

/** Minimal in-memory PSR-3 logger for assertions. */
final class RecordingLogger extends AbstractLogger
{
    /** @var list<array{level:string,message:string,context:array<string,mixed>}> */
    public array $records = [];

    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $this->records[] = ['level' => (string)$level, 'message' => (string)$message, 'context' => $context];
    }

    /** @return list<string> */
    public function events(): array
    {
        return array_map(static fn(array $record): string => (string)($record['context']['event'] ?? ''), $this->records);
    }
}
