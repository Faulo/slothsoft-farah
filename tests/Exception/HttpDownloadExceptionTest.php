<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Exception;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Farah\Module\Result\ResultInterface;

/**
 * HttpDownloadExceptionTest
 *
 * Documents the payload and response disposition carried by HttpDownloadException.
 *
 * @see HttpDownloadException
 *
 * @internal
 */
final class HttpDownloadExceptionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(HttpDownloadException::class), 'Failed to load class ' . HttpDownloadException::class . '.');
    }
    
    #[Test]
    #[DataProvider('dispositionProvider')]
    public function testPreservesPayloadAndDisposition(?bool $inline): void {
        $payload = $this->createMock(ResultInterface::class);
        $exception = $inline === null ? new HttpDownloadException($payload) : new HttpDownloadException($payload, $inline);
        $this->assertSame($payload, $exception->getResult());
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