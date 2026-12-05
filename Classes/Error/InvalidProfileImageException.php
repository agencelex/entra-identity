<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Error;

use RuntimeException;

/**
 * The image payload received from Microsoft Entra is not an acceptable profile photo.
 * Callers must keep the current local photo untouched (this is not equivalent to "no photo").
 */
final class InvalidProfileImageException extends RuntimeException
{
    public const int EMPTY = 1764921001;
    public const int TOO_LARGE = 1764921002;
    public const int UNSUPPORTED_TYPE = 1764921003;
    public const int TYPE_MISMATCH = 1764921004;
    public const int INVALID_DIMENSIONS = 1764921005;
    public const int DECODING_FAILED = 1764921006;
    public const int ENCODING_FAILED = 1764921007;
    public const int GD_UNAVAILABLE = 1764921008;
}
