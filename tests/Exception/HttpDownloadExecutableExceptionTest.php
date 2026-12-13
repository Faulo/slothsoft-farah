<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Exception;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Farah\Module\Result\ResultStrategies;
use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\StreamBuilderStrategyInterface;

/**
 * HttpDownloadExecutableExceptionTest
 *
 * Documents the payload and response disposition carried by HttpDownloadExecutableException.
 *
 * @see HttpDownloadExecutableException
 *
 * @internal
 */
final class HttpDownloadExecutableExceptionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(HttpDownloadExecutableException::class), 'Failed to load class ' . HttpDownloadExecutableException::class . '.');
    }
    
    #[Test]
    #[DataProvider('dispositionProvider')]
    public function testPreservesPayloadAndDisposition(?bool $inline): void {
        $payload = new ResultStrategies($this->createMock(StreamBuilderStrategyInterface::class));
        $exception = $inline === null ? new HttpDownloadExecutableException($payload) : new HttpDownloadExecutableException($payload, $inline);
        $this->assertSame($payload, $exception->getExecutable());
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