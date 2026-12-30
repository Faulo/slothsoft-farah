<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Http;

use GuzzleHttp\Psr7\Uri;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use RuntimeException;
use Slothsoft\Core\IO\HTTPFile;
use Slothsoft\FarahTesting\Module\AbstractTestCase;

/**
 * MessageFactoryTest
 *
 * @see MessageFactory
 *
 * @internal
 */
final class MessageFactoryTest extends AbstractTestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(MessageFactory::class), 'Failed to load class ' . MessageFactory::class . '.');
    }
    
    /** @return iterable<string, array{string}> */
    public static function responseContents(): iterable {
        yield 'empty' => [''];
        yield 'binary' => ["a\0b\xffc"];
        yield 'larger than temporary memory buffer' => [str_repeat('0123456789', 300000)];
    }
    
    #[Test]
    #[DataProvider('responseContents')]
    public function testContentsRoundTrip(string $contents): void {
        $stream = MessageFactory::createStreamFromContents($contents);
        try {
            $this->assertSame(0, $stream->tell());
            $this->assertSame($contents, $stream->getContents());
        } finally {
            $stream->close();
        }
    }
    
    #[Test]
    public function testMissingFileThrows(): void {
        $file = HTTPFile::createFromPath(temp_file(__METHOD__));
        $this->expectException(RuntimeException::class);
        MessageFactory::createStreamFromFile($file);
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testTemporaryStreamOpenFailureThrows(): void {
        stream_wrapper_unregister('php');
        try {
            $this->expectException(RuntimeException::class);
            MessageFactory::createStreamFromContents('body');
        } finally {
            stream_wrapper_restore('php');
        }
    }
    
    #[Test]
    public function testTypedResponseUsesOnlyCallerHeaders(): void {
        $response = MessageFactory::createServerResponse(200, ['Content-Type' => 'application/octet-stream'], MessageFactory::createStreamFromContents('small'));
        $this->assertSame(['Content-Type' => ['application/octet-stream']], $response->getHeaders());
        $this->assertSame(5, $response->getBody()->getSize());
    }
    
    #[Test]
    public function testResponsePreservesExplicitHeaders(): void {
        $headers = ['Content-Type' => ['text/event-stream'], 'X-Accel-Buffering' => ['no'], 'X-Content-Type-Options' => ['nosniff']];
        $this->assertSame($headers, MessageFactory::createServerResponse(200, $headers)->getHeaders());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    #[TestWith(['HTTP/1.0', '1.0'])]
    #[TestWith(['HTTP/2.0', '2.0'])]
    #[TestWith(['1.1', '1.1'])]
    #[TestWith([null, '1.1'])]
    public function testCustomRequestProtocolVersion(?string $protocol, string $expected): void {
        if ($protocol === null) {
            unset($_SERVER['SERVER_PROTOCOL']);
        } else {
            $_SERVER['SERVER_PROTOCOL'] = $protocol;
        }
        
        $request = MessageFactory::createCustomRequest('GET', new Uri('/'));
        $this->assertSame($expected, $request->getProtocolVersion());
        $this->assertSame($protocol, $request->getServerParams()['SERVER_PROTOCOL'] ?? null);
    }
    
    #[Test]
    public function testCreateServerRequest(): void {
        $_SERVER['REQUEST_URI'] = 'farah://slothsoft@farah/?a=b';
        $pageRequest = MessageFactory::createServerRequest();
        $this->assertEquals('a=b', $pageRequest->getUri()
            ->getQuery());
    }
}
