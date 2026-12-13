<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Result\StreamBuilderStrategy;

use DOMDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Constraint\IsIdentical;
use PHPUnit\Framework\Constraint\IsTrue;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\IO\FileInfo;
use Slothsoft\Core\IO\Writable\Delegates\DOMWriterFromDocumentDelegate;
use Slothsoft\Farah\Module\Result\ResultInterface;

/**
 * DOMWriterStreamBuilderTest
 *
 * @see DOMWriterStreamBuilder
 *
 * @internal
 */
final class DOMWriterStreamBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(DOMWriterStreamBuilder::class), "Failed to load class 'Slothsoft\Farah\Module\Result\StreamBuilderStrategy\DOMWriterStreamBuilder'!");
    }
    
    private DOMDocument $document;
    
    private function createSuT(string $content, string $name): DOMWriterStreamBuilder {
        $this->document = new DOMDocument();
        $this->document->loadXML($content);
        
        $writer = new DOMWriterFromDocumentDelegate(function (): DOMDocument {
            return $this->document;
        });
        
        return new DOMWriterStreamBuilder($writer, $name);
    }
    
    #[Test]
    public function test_buildFileWriter(): void {
        $content = '<xml>test content</xml>';
        $name = 'test.txt';
        
        $sut = $this->createSuT($content, $name);
        $context = $this->createMock(ResultInterface::class);
        
        $actual = $sut->buildFileWriter($context);
        
        $this->assertThat(FileInfo::readContents($actual->toFile()), new IsIdentical($this->document->saveXML()));
    }
    
    #[Test]
    public function test_buildFileWriter_usesDOMWriter(): void {
        $expected = new AllWriterMock();
        $context = $this->createMock(ResultInterface::class);
        $sut = new DOMWriterStreamBuilder($expected, 'test');
        
        $actual = $sut->buildFileWriter($context);
        
        $this->assertThat($actual, new IsIdentical($expected));
    }
    
    #[Test]
    public function test_buildChunkWriter(): void {
        $content = '<xml>test content</xml>';
        $name = 'test.txt';
        
        $sut = $this->createSuT($content, $name);
        $context = $this->createMock(ResultInterface::class);
        
        $actual = implode('', iterator_to_array($sut->buildChunkWriter($context)->toChunks(), false));
        
        $this->assertThat($actual, new IsIdentical($this->document->saveXML()));
    }
    
    #[Test]
    public function test_buildChunkWriter_usesDOMWriter(): void {
        $expected = new AllWriterMock();
        $context = $this->createMock(ResultInterface::class);
        $sut = new DOMWriterStreamBuilder($expected, 'test');
        
        $actual = $sut->buildChunkWriter($context);
        
        $this->assertThat($actual, new IsIdentical($expected));
    }
    
    #[Test]
    public function test_buildDOMWriter(): void {
        $content = '<xml>test content</xml>';
        $name = 'test.xml';
        
        $sut = $this->createSuT($content, $name);
        $context = $this->createMock(ResultInterface::class);
        
        $actual = $sut->buildDOMWriter($context)->toDocument();
        
        $this->assertThat($actual, new IsIdentical($this->document));
    }
    
    #[Test]
    public function test_buildDOMWriter_usesDOMWriter(): void {
        $expected = new AllWriterMock();
        $context = $this->createMock(ResultInterface::class);
        $sut = new DOMWriterStreamBuilder($expected, 'test');
        
        $actual = $sut->buildDOMWriter($context);
        
        $this->assertThat($actual, new IsIdentical($expected));
    }
    
    #[Test]
    #[DataProvider('namespaceExamples')]
    public function test_buildStreamFileName(string $content, string $extension, string $mimeType): void {
        $name = 'test';
        
        $sut = $this->createSuT($content, $name);
        $context = $this->createMock(ResultInterface::class);
        
        $actual = $sut->buildStreamFileName($context);
        
        $this->assertThat($actual, new IsIdentical("$name.$extension"));
    }
    
    /**
     * @return iterable<array{0: string, 1: string, 2: string}>
     */
    public static function namespaceExamples(): iterable {
        yield 'xml' => [
            '<xml>test content</xml>',
            'xml',
            'application/xml'
        ];
        yield 'html' => [
            '<xml xmlns="http://www.w3.org/1999/xhtml">test content</xml>',
            'xhtml',
            'application/xhtml+xml'
        ];
        yield 'svg' => [
            '<xml xmlns="http://www.w3.org/2000/svg">test content</xml>',
            'svg',
            'image/svg+xml'
        ];
        yield 'xslt' => [
            '<xml xmlns="http://www.w3.org/1999/XSL/Transform">test content</xml>',
            'xsl',
            'application/xslt+xml'
        ];
        yield 'xsd' => [
            '<xml xmlns="http://www.w3.org/2001/XMLSchema">test content</xml>',
            'xsd',
            'application/x-xsd+xml'
        ];
    }
    
    #[Test]
    public function test_buildStreamCharset(): void {
        $content = '<xml>test content</xml>';
        $name = 'test';
        
        $sut = $this->createSuT($content, $name);
        $context = $this->createMock(ResultInterface::class);
        
        $this->assertThat($sut->buildStreamCharset($context), new IsIdentical('UTF-8'));
    }
    
    #[Test]
    public function test_buildStreamFileStatistics(): void {
        $content = '<xml>test content</xml>';
        $name = 'test';
        
        $sut = $this->createSuT($content, $name);
        $context = $this->createMock(ResultInterface::class);
        
        $this->assertThat($sut->buildStreamFileStatistics($context), new IsIdentical([]));
    }
    
    #[Test]
    #[DataProvider('namespaceExamples')]
    public function test_buildStreamMimeType(string $content, string $extension, string $mimeType): void {
        $name = 'test';
        
        $sut = $this->createSuT($content, $name);
        $context = $this->createMock(ResultInterface::class);
        
        $this->assertThat($sut->buildStreamMimeType($context), new IsIdentical($mimeType));
    }
    
    #[Test]
    public function test_buildStreamIsBufferable(): void {
        $content = '<xml>test content</xml>';
        $name = 'test';
        
        $sut = $this->createSuT($content, $name);
        $context = $this->createMock(ResultInterface::class);
        
        $this->assertThat($sut->buildStreamIsBufferable($context), new IsTrue());
    }
    
    #[Test]
    public function test_buildStreamHash(): void {
        $content = '<xml>test content</xml>';
        $name = 'test';
        
        $sut = $this->createSuT($content, $name);
        $context = $this->createMock(ResultInterface::class);
        
        $xml = $this->document->saveXML();
        $this->assertIsString($xml);
        $this->assertThat($sut->buildStreamHash($context), new IsIdentical(md5($xml)));
    }
    
    #[Test]
    public function test_buildStringWriter(): void {
        $content = '<xml>test content</xml>';
        $name = 'test';
        
        $sut = $this->createSuT($content, $name);
        $context = $this->createMock(ResultInterface::class);
        
        $actual = $sut->buildStringWriter($context)->toString();
        
        $this->assertThat($actual, new IsIdentical($this->document->saveXML()));
    }
    
    #[Test]
    public function test_buildStringWriter_usesDOMWriter(): void {
        $expected = new AllWriterMock();
        $context = $this->createMock(ResultInterface::class);
        $sut = new DOMWriterStreamBuilder($expected, 'test');
        
        $actual = $sut->buildStringWriter($context);
        
        $this->assertThat($actual, new IsIdentical($expected));
    }
    
    #[Test]
    public function test_buildStreamWriter(): void {
        $content = '<xml>test content</xml>';
        $name = 'test';
        
        $sut = $this->createSuT($content, $name);
        $context = $this->createMock(ResultInterface::class);
        
        $actual = (string) $sut->buildStreamWriter($context)->toStream();
        
        $this->assertThat($actual, new IsIdentical($this->document->saveXML()));
    }
    
    #[Test]
    public function test_buildStreamWriter_usesDOMWriter(): void {
        $expected = new AllWriterMock();
        $context = $this->createMock(ResultInterface::class);
        $sut = new DOMWriterStreamBuilder($expected, 'test');
        
        $actual = $sut->buildStreamWriter($context);
        
        $this->assertThat($actual, new IsIdentical($expected));
    }
    
    #[Test]
    public function test_toDocument(): void {
        $content = '<xml>test content</xml>';
        $name = 'test';
        
        $sut = $this->createSuT($content, $name);
        
        $actual = $sut->toDocument();
        
        $this->assertThat($actual, new IsIdentical($this->document));
    }
}
