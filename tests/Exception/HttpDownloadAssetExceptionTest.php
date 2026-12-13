<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Exception;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Farah\Module\Executable\ExecutableStrategies;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\ResultBuilderStrategyInterface;

/**
 * HttpDownloadAssetExceptionTest
 *
 * Documents the payload and response disposition carried by HttpDownloadAssetException.
 *
 * @see HttpDownloadAssetException
 *
 * @internal
 */
final class HttpDownloadAssetExceptionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(HttpDownloadAssetException::class), 'Failed to load class ' . HttpDownloadAssetException::class . '.');
    }
    
    #[Test]
    #[DataProvider('dispositionProvider')]
    public function testPreservesPayloadAndDisposition(?bool $inline): void {
        $payload = new ExecutableStrategies($this->createMock(ResultBuilderStrategyInterface::class));
        $exception = $inline === null ? new HttpDownloadAssetException($payload) : new HttpDownloadAssetException($payload, $inline);
        $this->assertSame($payload, $exception->getStrategies());
        $this->assertSame($inline ?? false, $exception->isInline());
    }
    
    /**
     * @return iterable<array{0: bool|null}>
     */
    public static function dispositionProvider(): iterable {
        yield 'attachment by default' => [null];
        yield 'explicit attachment' => [false];
        yield 'inline' => [true];
    }
}