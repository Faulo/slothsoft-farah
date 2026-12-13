<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\ResponseStrategy;

use Exception;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\IO\FileInfo;
use Slothsoft\Core\IO\Writable\Adapter\StreamWriterFromChunkWriter;
use Slothsoft\Core\IO\Writable\Delegates\ChunkWriterFromChunksDelegate;
use Slothsoft\Farah\Http\MessageFactory;

/**
 * SendBodyStrategyTest
 *
 * @see SendBodyStrategy
 *
 * @internal
 */
final class SendBodyStrategyTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(SendBodyStrategy::class), "Failed to load class 'Slothsoft\Farah\ResponseStrategy\SendBodyStrategy'!");
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testBufferedOutputIsNotFlushed(): void {
        $response = MessageFactory::createServerResponse(200, [], MessageFactory::createStreamFromContents('body'));
        ob_start();
        try {
            echo 'prefix:';
            $level = ob_get_level();
            (new SendBodyStrategy())->process($response);
            $this->assertSame($level, ob_get_level());
            $this->assertSame('prefix:body', ob_get_contents());
        } finally {
            ob_end_clean();
        }
    }
    
    /**
     * @throws Exception
     */
    #[Test]
    #[RunInSeparateProcess]
    public function testAlternateDestinationDoesNotChangeOutputBuffers(): void {
        $file = temp_file(__CLASS__);
        $response = MessageFactory::createServerResponse(200, ['X-Accel-Buffering' => 'no'], MessageFactory::createStreamFromContents('body'));
        ob_start();
        try {
            echo 'prefix:';
            $level = ob_get_level();
            (new SendBodyStrategy($file))->process($response);
            $this->assertSame($level, ob_get_level());
            $this->assertSame('prefix:', ob_get_contents());
            $this->assertSame('body', FileInfo::readContents($file));
        } finally {
            ob_end_clean();
        }
    }
    
    /**
     * @param array<string, string> $headers
     */
    #[Test]
    #[DataProvider('bufferabilityProvider')]
    #[RunInSeparateProcess]
    public function testDestinationSeesStreamingChunksBeforeProducerFinishes(array $headers, bool $flush): void {
        $this->assertTrue(stream_wrapper_register('farah-test-output', BufferedOutputStream::class));
        ob_start();
        try {
            echo 'unrelated output';
            $level = ob_get_level();
            $writer = new ChunkWriterFromChunksDelegate(function () use ($flush): iterable {
                yield 'first';
                $this->assertSame($flush ? 'first' : '', BufferedOutputStream::$published);
                yield 'second';
                $this->assertSame($flush ? 'firstsecond' : '', BufferedOutputStream::$published);
            });
            $input = (new StreamWriterFromChunkWriter($writer, false))->toStream();
            $response = MessageFactory::createServerResponse(200, $headers, $input)->withStatus(201);
            (new SendBodyStrategy('farah-test-output://destination'))->process($response);
            $this->assertSame('firstsecond', BufferedOutputStream::$published);
            $this->assertSame($level, ob_get_level());
            $this->assertSame('unrelated output', ob_get_contents());
        } finally {
            ob_end_clean();
            stream_wrapper_unregister('farah-test-output');
        }
    }
    
    /**
     * @return iterable<array{array<string, string>, bool}>
     */
    public static function bufferabilityProvider(): iterable {
        yield 'explicit streaming header flushes each chunk' => [['x-accel-buffering' => 'NO'], true];
        yield 'explicit buffering waits for stream closure' => [['X-Accel-Buffering' => 'yes'], false];
        yield 'SSE and unknown size wait for stream closure by default' => [['Content-Type' => 'text/event-stream'], false];
    }
}
