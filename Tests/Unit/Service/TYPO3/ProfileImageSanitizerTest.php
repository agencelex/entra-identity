<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Tests\Unit\Service\TYPO3;

use Lex\Entra\Identity\Error\InvalidProfileImageException;
use Lex\Entra\Identity\Service\TYPO3\ProfileImageSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ProfileImageSanitizerTest extends TestCase
{
    private ProfileImageSanitizer $subject;

    protected function setUp(): void
    {
        $this->subject = new ProfileImageSanitizer();
    }

    public function testValidJpegIsAcceptedAndReEncodedAsJpeg(): void
    {
        $result = $this->subject->sanitize($this->jpeg(64, 48));

        self::assertSame('jpg', $result->extension);
        self::assertSame('image/jpeg', $result->mimeType);
        self::assertSame(64, $result->width);
        self::assertSame(48, $result->height);
        self::assertStringStartsWith("\xFF\xD8\xFF", $result->data);
        $info = getimagesizefromstring($result->data);
        self::assertIsArray($info);
        self::assertSame([64, 48, IMAGETYPE_JPEG], [$info[0], $info[1], $info[2]]);
    }

    public function testValidPngIsAcceptedAndKeepsItsTransparency(): void
    {
        $result = $this->subject->sanitize($this->png(32, 32, transparent: true));

        self::assertSame('png', $result->extension);
        self::assertSame('image/png', $result->mimeType);
        self::assertStringStartsWith("\x89PNG\r\n\x1A\n", $result->data);

        $decoded = imagecreatefromstring($result->data);
        self::assertInstanceOf(\GdImage::class, $decoded);
        $alpha = (imagecolorat($decoded, 0, 0) >> 24) & 0x7F;
        self::assertSame(127, $alpha, 'Fully transparent pixel must stay transparent');
    }

    public function testReEncodingIsDeterministicSoUnchangedPhotosAreDetected(): void
    {
        $source = $this->jpeg(64, 64);

        self::assertSame($this->subject->sanitize($source)->data, $this->subject->sanitize($source)->data);
    }

    public function testExifMetadataIsStripped(): void
    {
        $exif = "Exif\x00\x00" . 'GPS 48.8566N 2.3522E secret-device-serial';
        $source = $this->insertJpegSegment($this->jpeg(16, 16), "\xFF\xE1", $exif);
        self::assertStringContainsString('secret-device-serial', $source);

        $result = $this->subject->sanitize($source);

        self::assertStringNotContainsString('Exif', $result->data);
        self::assertStringNotContainsString('secret-device-serial', $result->data);
    }

    public function testPayloadHiddenInJpegCommentIsStripped(): void
    {
        $source = $this->insertJpegSegment($this->jpeg(16, 16), "\xFF\xFE", '<script>alert(document.cookie)</script>');

        $result = $this->subject->sanitize($source);

        self::assertStringNotContainsString('<script>', $result->data);
    }

    public function testPayloadAppendedToAValidImageIsStripped(): void
    {
        $source = $this->jpeg(16, 16) . '<?php system($_GET["c"]); ?>';

        $result = $this->subject->sanitize($source);

        self::assertStringNotContainsString('<?php', $result->data);
    }

    public function testPayloadAppendedToAValidPngIsStripped(): void
    {
        $source = $this->png(16, 16) . '<html><script>alert(1)</script></html>';

        $result = $this->subject->sanitize($source);

        self::assertStringNotContainsString('<script>', $result->data);
    }

    /**
     * @return iterable<string, array{string, int}>
     */
    public static function rejectedPayloads(): iterable
    {
        yield 'empty' => ['', InvalidProfileImageException::EMPTY];
        yield 'plain text' => ['Hello, I am not an image', InvalidProfileImageException::UNSUPPORTED_TYPE];
        yield 'svg' => ['<?xml version="1.0"?><svg xmlns="http://www.w3.org/2000/svg" onload="alert(1)"><rect width="10" height="10"/></svg>', InvalidProfileImageException::UNSUPPORTED_TYPE];
        yield 'html' => ['<!DOCTYPE html><html><body><script>alert(1)</script></body></html>', InvalidProfileImageException::UNSUPPORTED_TYPE];
        yield 'php' => ['<?php echo shell_exec($_GET["c"]); ?>', InvalidProfileImageException::UNSUPPORTED_TYPE];
        yield 'gif/javascript polyglot' => ["GIF89a/*\x01\x00\x01\x00\x00\x00\x00*/=alert(1);//;", InvalidProfileImageException::UNSUPPORTED_TYPE];
        yield 'jpeg magic bytes only' => ["\xFF\xD8\xFF\xE0" . str_repeat("\x00", 32), InvalidProfileImageException::UNSUPPORTED_TYPE];
    }

    #[DataProvider('rejectedPayloads')]
    public function testNonImagePayloadIsRejected(string $payload, int $expectedCode): void
    {
        $this->expectException(InvalidProfileImageException::class);
        $this->expectExceptionCode($expectedCode);

        $this->subject->sanitize($payload);
    }

    public function testGifIsRejectedEvenIfItIsAValidImage(): void
    {
        $image = imagecreatetruecolor(8, 8);
        ob_start();
        imagegif($image);
        $gif = (string)ob_get_clean();

        $this->expectException(InvalidProfileImageException::class);
        $this->expectExceptionCode(InvalidProfileImageException::UNSUPPORTED_TYPE);

        $this->subject->sanitize($gif);
    }

    public function testHeavilyTruncatedJpegIsRejected(): void
    {
        $this->expectException(InvalidProfileImageException::class);

        $this->subject->sanitize(substr($this->jpeg(64, 64), 0, 200));
    }

    public function testJpegTruncatedBeforeItsImageDataIsRejected(): void
    {
        $jpeg = $this->jpeg(64, 64);
        // Cut right after the Start Of Scan marker: the header is valid, the pixels are missing
        $sos = strpos($jpeg, "\xFF\xDA");
        self::assertNotFalse($sos);

        $this->expectException(InvalidProfileImageException::class);
        $this->expectExceptionCode(InvalidProfileImageException::DECODING_FAILED);

        $this->subject->sanitize(substr($jpeg, 0, $sos));
    }

    public function testDecompressionBombIsRejectedBeforeDecoding(): void
    {
        // Small valid PNG whose header claims 50000x50000 pixels (~10 GB once decoded)
        $bomb = $this->withPngDimensions($this->png(8, 8), 50000, 50000);
        $info = getimagesizefromstring($bomb);
        self::assertIsArray($info);
        self::assertSame(50000, $info[0]);

        $this->expectException(InvalidProfileImageException::class);
        $this->expectExceptionCode(InvalidProfileImageException::INVALID_DIMENSIONS);

        $this->subject->sanitize($bomb);
    }

    public function testPixelCountLimitIsEnforced(): void
    {
        $subject = new ProfileImageSanitizer(maxDimension: 100, maxPixels: 50 * 50);

        $this->expectException(InvalidProfileImageException::class);
        $this->expectExceptionCode(InvalidProfileImageException::INVALID_DIMENSIONS);

        $subject->sanitize($this->png(60, 60));
    }

    public function testDimensionLimitIsEnforced(): void
    {
        $subject = new ProfileImageSanitizer(maxDimension: 32);

        $this->expectException(InvalidProfileImageException::class);
        $this->expectExceptionCode(InvalidProfileImageException::INVALID_DIMENSIONS);

        $subject->sanitize($this->jpeg(33, 10));
    }

    public function testByteSizeLimitIsEnforcedBeforeParsing(): void
    {
        $subject = new ProfileImageSanitizer(maxBytes: 100);

        $this->expectException(InvalidProfileImageException::class);
        $this->expectExceptionCode(InvalidProfileImageException::TOO_LARGE);

        $subject->sanitize(str_repeat('A', 101));
    }

    public function testHeaderDimensionsDifferentFromDecodedPixelsAreRejected(): void
    {
        // Header lies about the size (within limits): the decoder disagrees
        $lying = $this->withPngDimensions($this->png(8, 8), 16, 16);

        $this->expectException(InvalidProfileImageException::class);

        $this->subject->sanitize($lying);
    }

    private function jpeg(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        imagefilledrectangle($image, 0, 0, $width - 1, $height - 1, (int)imagecolorallocate($image, 200, 30, 30));
        imagefilledellipse($image, intdiv($width, 2), intdiv($height, 2), intdiv($width, 2), intdiv($height, 2), (int)imagecolorallocate($image, 20, 30, 200));
        ob_start();
        imagejpeg($image, null, 85);
        return (string)ob_get_clean();
    }

    private function png(int $width, int $height, bool $transparent = false): string
    {
        $image = imagecreatetruecolor($width, $height);
        if ($transparent) {
            imagealphablending($image, false);
            imagesavealpha($image, true);
            imagefill($image, 0, 0, (int)imagecolorallocatealpha($image, 0, 0, 0, 127));
        } else {
            imagefill($image, 0, 0, (int)imagecolorallocate($image, 10, 120, 10));
        }
        ob_start();
        imagepng($image);
        return (string)ob_get_clean();
    }

    /**
     * Inserts a marker segment (APPn, COM...) right after the JPEG SOI marker
     */
    private function insertJpegSegment(string $jpeg, string $marker, string $payload): string
    {
        $segment = $marker . pack('n', strlen($payload) + 2) . $payload;
        return substr($jpeg, 0, 2) . $segment . substr($jpeg, 2);
    }

    /**
     * Rewrites the IHDR width/height of a PNG (with a correct CRC so decoders don't bail out on it)
     */
    private function withPngDimensions(string $png, int $width, int $height): string
    {
        // Signature (8) + IHDR length (4) + "IHDR" (4) => width at offset 16, height at 20; IHDR data is 13 bytes
        $ihdrData = pack('NN', $width, $height) . substr($png, 24, 5);
        $crc = pack('N', crc32('IHDR' . $ihdrData));
        return substr($png, 0, 16) . $ihdrData . $crc . substr($png, 33);
    }
}
