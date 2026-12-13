<?php
declare(strict_types = 1);

namespace Slothsoft\Farah;

use ArrayObject;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * HTTPRequestTest
 *
 * @see HTTPRequest
 *
 * @internal
 */
final class HTTPRequestTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(HTTPRequest::class), "Failed to load class 'Slothsoft\Farah\HTTPRequest'!");
    }
    
    #[Test]
    public function testEmptyBodyIsSuccessful(): void {
        $request = new HTTPRequest();
        $this->assertSame('', $request->getBody());
        $this->assertSame('', $request->getInput());
        $this->assertNull($request->getBodyJSON());
        $this->assertNull($request->getInputJSON());
    }
    
    #[Test]
    public function testLegacyInputCanUseArrayAccess(): void {
        $request = new HTTPRequest();
        $input = new ArrayObject();
        $request->input = $input;
        $request->setInputValue(1, ['nested' => 'value']);
        
        $this->assertTrue($request->hasInputValue(1));
        $this->assertSame(['nested' => 'value'], $request->getInputValue(1));
        $this->assertSame($input, $request->input);
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testUnavailableBodyPreservesFalseResult(): void {
        $request = new HTTPRequest();
        stream_wrapper_unregister('php');
        try {
            $this->assertTrue(stream_wrapper_register('php', UnreadableInputStream::class));
            $this->assertFalse($request->getBody());
            $this->assertFalse($request->getInput());
        } finally {
            stream_wrapper_restore('php');
        }
    }
    
    /** @return iterable<string, array{string}> */
    public static function jsonReaders(): iterable {
        yield 'body' => ['getBodyJSON'];
        yield 'legacy input' => ['getInputJSON'];
    }
    
    #[Test]
    #[RunInSeparateProcess]
    #[DataProvider('jsonReaders')]
    public function testUnavailableJSONBodyThrows(string $reader): void {
        $request = new HTTPRequest();
        stream_wrapper_unregister('php');
        try {
            $this->assertTrue(stream_wrapper_register('php', UnreadableInputStream::class));
            $this->expectException(RuntimeException::class);
            $this->expectExceptionMessage('Unable to read request body.');
            $request->$reader();
        } finally {
            stream_wrapper_restore('php');
        }
    }
    
    #[Test]
    public function testInitRecognizesHttpsEnvironment(): void {
        $request = new HTTPRequest();
        $request->init([
            'HTTPS' => 'on'
        ]);
        $request->setPath('/page');
        
        $this->assertSame('https://localhost/page', $request->getURL());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testProtocolRecognitionIsBoolean(): void {
        $request = new HTTPRequest();
        $this->assertTrue($request->protocolRecognised);
        
        $request->init(['SERVER_PROTOCOL' => 'HTTP/2.0']);
        $this->assertTrue($request->protocolRecognised);
        $this->assertSame(2, $request->protocolMajorVersion);
        $this->assertSame(0, $request->protocolMinorVersion);
        
        $request->init(['SERVER_PROTOCOL' => 'invalid']);
        $this->assertFalse($request->protocolRecognised);
    }
}
