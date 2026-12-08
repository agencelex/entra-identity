<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Security\SudoMode;

use RuntimeException;
use Throwable;

/**
 * A Sudo request was refused. The reason is a short, fixed code that is safe to write to a log;
 * it never contains a token, code, proof or any user-supplied value.
 */
final class SudoModeDeniedException extends RuntimeException
{
    public function __construct(public readonly string $reason, ?Throwable $previous = null)
    {
        parent::__construct('Sudo refused: ' . $reason, 0, $previous);
    }
}
