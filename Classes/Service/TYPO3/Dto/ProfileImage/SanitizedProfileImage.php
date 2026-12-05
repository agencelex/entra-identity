<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\TYPO3\Dto\ProfileImage;

/**
 * A profile photo that has been validated and re-encoded from scratch.
 * $data contains only the pixels re-encoded by GD: no metadata, no trailing payload.
 */
final readonly class SanitizedProfileImage
{
    public function __construct(
        public string $data,
        public string $extension,
        public string $mimeType,
        public int $width,
        public int $height,
    ) {}
}
