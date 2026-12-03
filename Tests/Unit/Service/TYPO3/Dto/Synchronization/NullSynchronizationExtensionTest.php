<?php declare(strict_types=1);
namespace Lex\Entra\Identity\Tests\Unit\Service\TYPO3\Dto\Synchronization;
use Lex\Entra\Identity\Service\TYPO3\Dto\Synchronization\NullSynchronizationExtension;
use Lex\Entra\Identity\Service\TYPO3\Dto\Synchronization\SyncOptions;
use Lex\Entra\Identity\Service\TYPO3\Dto\Synchronization\SyncResult;
use PHPUnit\Framework\TestCase;
final class NullSynchronizationExtensionTest extends TestCase
{
    public function testNeutralExtensionDoesNotMutateResult(): void
    {
        $extension = new NullSynchronizationExtension();
        $options = new SyncOptions(true, true, false, false);
        $result = new SyncResult(false);
        $before = $result->toArray();
        $extension->afterCompleteSnapshot([], [], $options, $result);
        $extension->afterUnavailableSnapshot($options, $result);
        self::assertSame($before, $result->toArray());
        self::assertSame([], $result->extensionMetrics);
    }
}
