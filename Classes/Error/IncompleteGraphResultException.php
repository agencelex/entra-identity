<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Error;

use RuntimeException;

/**
 * The Graph response is not a complete assignment set.
 * Callers must not treat it as evidence that users lost their assignments.
 */
final class IncompleteGraphResultException extends RuntimeException
{
}
