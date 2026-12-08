<?php declare(strict_types=1);

namespace Lex\Entra\Identity\Tests\Unit\Security\SudoMode;

use Lex\Entra\Identity\Configuration\Backend\ExtensionSettings;
use Lex\Entra\Identity\Configuration\Backend\SudoModeSettings;
use PHPUnit\Framework\TestCase;

final class SudoModeSettingsTest extends TestCase
{
    public function testStandardIsDefaultAndNativeRemainsAvailable(): void
    {
        self::assertTrue((new SudoModeSettings(new ExtensionSettings([])))->isEnabled());
        $native = new SudoModeSettings(new ExtensionSettings(['backend' => ['sudoMode' => ['strategy' => 'native']]]));
        self::assertTrue($native->isRecognized());
        self::assertFalse($native->isEnabled());
    }

    public function testUnknownStrategyDoesNotSilentlyDowngrade(): void
    {
        $invalid = new SudoModeSettings(new ExtensionSettings(['backend' => ['sudoMode' => ['strategy' => 'invalid']]]));
        self::assertTrue($invalid->isEnabled());
        self::assertFalse($invalid->isRecognized());
    }

    public function testMissingOriginPolicyDefaultsToNativeAndFailsClosedOtherwise(): void
    {
        self::assertTrue((new SudoModeSettings(new ExtensionSettings([])))->allowsNativeFallbackWithoutOrigin());
        $strict = new SudoModeSettings(new ExtensionSettings(['backend' => ['sudoMode' => ['missingOriginPolicy' => 'refuse']]]));
        self::assertFalse($strict->allowsNativeFallbackWithoutOrigin());
        self::assertSame('refuse', $strict->getMissingOriginPolicy());
        $typo = new SudoModeSettings(new ExtensionSettings(['backend' => ['sudoMode' => ['missingOriginPolicy' => 'natve']]]));
        self::assertFalse($typo->allowsNativeFallbackWithoutOrigin());
        $notAString = new SudoModeSettings(new ExtensionSettings(['backend' => ['sudoMode' => ['missingOriginPolicy' => ['native']]]]));
        self::assertFalse($notAString->allowsNativeFallbackWithoutOrigin());
    }
}
