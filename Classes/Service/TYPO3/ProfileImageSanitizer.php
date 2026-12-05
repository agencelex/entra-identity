<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Service\TYPO3;

use Lex\Entra\Identity\Error\InvalidProfileImageException;
use Lex\Entra\Identity\Service\TYPO3\Dto\ProfileImage\SanitizedProfileImage;

/**
 * Validates a raw profile photo received from Microsoft Entra and re-encodes it.
 *
 * Nothing about the payload is trusted: the type is sniffed from the bytes, the declared dimensions are
 * bounded before decoding (decompression bombs), and the pixels are re-encoded by GD so that any metadata
 * (EXIF/GPS, comments), appended data or polyglot content is dropped.
 */
class ProfileImageSanitizer
{
    /** Microsoft 365 HD photos are at most ~4 MB */
    public const int DEFAULT_MAX_BYTES = 5 * 1024 * 1024;

    /** The largest Microsoft 365 photo size is 648x648; keep generous headroom */
    public const int DEFAULT_MAX_DIMENSION = 2048;

    public const int DEFAULT_MAX_PIXELS = 2048 * 2048;

    public const int JPEG_QUALITY = 90;

    /** Allowed types: IMAGETYPE_* => [mime type, file extension] */
    private const array ALLOWED_TYPES = [
        IMAGETYPE_JPEG => ['image/jpeg', 'jpg'],
        IMAGETYPE_PNG => ['image/png', 'png'],
    ];

    public function __construct(
        private readonly int $maxBytes = self::DEFAULT_MAX_BYTES,
        private readonly int $maxDimension = self::DEFAULT_MAX_DIMENSION,
        private readonly int $maxPixels = self::DEFAULT_MAX_PIXELS,
    ) {}

    /**
     * @throws InvalidProfileImageException
     */
    public function sanitize(string $data): SanitizedProfileImage
    {
        // 1. Size, before any parsing
        $size = strlen($data);
        if ($size === 0) {
            throw new InvalidProfileImageException('The image is empty', InvalidProfileImageException::EMPTY);
        }
        if ($size > $this->maxBytes) {
            throw new InvalidProfileImageException('The image is too large (' . $size . ' bytes, max ' . $this->maxBytes . ')', InvalidProfileImageException::TOO_LARGE);
        }

        if (!function_exists('imagecreatefromstring')) {
            throw new InvalidProfileImageException('The PHP GD extension is required to process profile photos', InvalidProfileImageException::GD_UNAVAILABLE);
        }

        // 2. Type detection from the content (two independent detectors must agree)
        $sniffedMimeType = (new \finfo(FILEINFO_MIME_TYPE))->buffer($data);
        $allowedMimeTypes = array_column(self::ALLOWED_TYPES, 0);
        if (!is_string($sniffedMimeType) || !in_array($sniffedMimeType, $allowedMimeTypes, true)) {
            throw new InvalidProfileImageException('Unsupported image type "' . (is_string($sniffedMimeType) ? $sniffedMimeType : 'unknown') . '"', InvalidProfileImageException::UNSUPPORTED_TYPE);
        }

        $imageInfo = @getimagesizefromstring($data);
        if ($imageInfo === false || !isset(self::ALLOWED_TYPES[$imageInfo[2]])) {
            throw new InvalidProfileImageException('The image header could not be parsed or the type is not supported', InvalidProfileImageException::UNSUPPORTED_TYPE);
        }

        $imageType = $imageInfo[2];
        [$mimeType, $extension] = self::ALLOWED_TYPES[$imageType];
        if ($mimeType !== $sniffedMimeType) {
            throw new InvalidProfileImageException('Inconsistent image type ("' . $sniffedMimeType . '" vs "' . $mimeType . '")', InvalidProfileImageException::TYPE_MISMATCH);
        }

        // 3. Declared dimensions, before decoding (decompression bomb guard)
        $width = (int)$imageInfo[0];
        $height = (int)$imageInfo[1];
        if ($width <= 0 || $height <= 0
            || $width > $this->maxDimension || $height > $this->maxDimension
            || $width * $height > $this->maxPixels) {
            throw new InvalidProfileImageException('Invalid image dimensions ' . $width . 'x' . $height, InvalidProfileImageException::INVALID_DIMENSIONS);
        }

        // 4. Decode (any warning is considered a failure) and re-encode
        $image = $this->runStrict(static fn() => imagecreatefromstring($data));
        if (!$image instanceof \GdImage) {
            throw new InvalidProfileImageException('The image could not be decoded', InvalidProfileImageException::DECODING_FAILED);
        }

        if (imagesx($image) !== $width || imagesy($image) !== $height) {
            throw new InvalidProfileImageException('Decoded dimensions do not match the image header', InvalidProfileImageException::INVALID_DIMENSIONS);
        }

        $encoded = $this->encode($image, $imageType);
        if ($encoded === '') {
            throw new InvalidProfileImageException('The image could not be re-encoded', InvalidProfileImageException::ENCODING_FAILED);
        }

        return new SanitizedProfileImage($encoded, $extension, $mimeType, $width, $height);
    }

    protected function encode(\GdImage $image, int $imageType): string
    {
        ob_start();
        try {
            if ($imageType === IMAGETYPE_PNG) {
                imagealphablending($image, false);
                imagesavealpha($image, true);
                $success = $this->runStrict(static fn() => imagepng($image));
            } else {
                imageinterlace($image, false);
                $success = $this->runStrict(static fn() => imagejpeg($image, null, self::JPEG_QUALITY));
            }
        } finally {
            $encoded = (string)ob_get_clean();
        }

        return $success === true ? $encoded : '';
    }

    /**
     * Runs a GD call and turns any PHP warning/notice it raises into a failure (returns false).
     */
    private function runStrict(callable $callable): mixed
    {
        $failed = false;
        set_error_handler(static function () use (&$failed): bool {
            $failed = true;
            return true;
        });
        try {
            $result = $callable();
        } finally {
            restore_error_handler();
        }

        return $failed ? false : $result;
    }
}
