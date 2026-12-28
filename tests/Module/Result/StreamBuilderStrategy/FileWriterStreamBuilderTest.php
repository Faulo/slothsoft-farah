<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Result\StreamBuilderStrategy;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Constraint\IsIdentical;
use PHPUnit\Framework\Constraint\IsTrue;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Core\IO\FileInfo;
use Slothsoft\Core\IO\FileInfoFactory;
use Slothsoft\Core\IO\Writable\FileWriterInterface;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Result\ResultInterface;
use Slothsoft\FarahTesting\Constraints\DOMNodeEqualTo;
use SplFileInfo;

/**
 * FileWriterStreamBuilderTest
 *
 * @see FileWriterStreamBuilder
 *
 * @internal
 */
final class FileWriterStreamBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FileWriterStreamBuilder::class), "Failed to load class 'Slothsoft\Farah\Module\Result\StreamBuilderStrategy\FileWriterStreamBuilder'!");
    }
    
    /** @return iterable<string, array{string}> */
    public static function metadataOperations(): iterable {
        yield 'statistics' => ['buildStreamFileStatistics'];
        yield 'hash' => ['buildStreamHash'];
    }
    
    #[Test]
    #[DataProvider('metadataOperations')]
    public function testRequiredMissingFileThrows(string $operation): void {
        $writer = $this->createMock(FileWriterInterface::class);
        $file = temp_file(__METHOD__);
        $writer->method('toFile')->willReturn(new SplFileInfo($file));
        $builder = new FileWriterStreamBuilder($writer, 'missing.txt');
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage($file);
        $builder->$operation($this->createMock(ResultInterface::class));
    }
    
    private FileInfo $file;
    
    private function createSuT(string $content, string $name): FileWriterStreamBuilder {
        $this->file = FileInfoFactory::createFromString($content);
        
        $writer = $this->createMock(FileWriterInterface::class);
        $writer->method('toFile')->willReturn($this->file);
        
        return new FileWriterStreamBuilder($writer, $name);
    }
    
    #[Test]
    public function test_buildFileWriter(): void {
        $expected = $this->createMock(FileWriterInterface::class);
        
        $sut = new FileWriterStreamBuilder($expected, 'test');
        $context = $this->createMock(ResultInterface::class);
        
        $actual = $sut->buildFileWriter($context);
        
        $this->assertThat($actual, new IsIdentical($expected));
    }
    
    #[Test]
    public function test_buildFileWriter_usesFileWriter(): void {
        $expected = new AllWriterMock();
        $context = $this->createMock(ResultInterface::class);
        $sut = new FileWriterStreamBuilder($expected, 'test');
        
        $actual = $sut->buildFileWriter($context);
        
        $this->assertThat($actual, new IsIdentical($expected));
    }
    
    #[Test]
    public function test_buildChunkWriter(): void {
        $expected = 'test content';
        $name = 'test.txt';
        
        $sut = $this->createSuT($expected, $name);
        $context = $this->createMock(ResultInterface::class);
        
        $actual = implode('', iterator_to_array($sut->buildChunkWriter($context)->toChunks(), false));
        
        $this->assertThat($actual, new IsIdentical($expected));
    }
    
    #[Test]
    public function test_buildChunkWriter_usesFileWriter(): void {
        $expected = new AllWriterMock();
        $context = $this->createMock(ResultInterface::class);
        $sut = new FileWriterStreamBuilder($expected, 'test');
        
        $actual = $sut->buildChunkWriter($context);
        
        $this->assertThat($actual, new IsIdentical($expected));
    }
    
    #[Test]
    public function test_buildDOMWriter(): void {
        $expected = '<xml>test content</xml>';
        $name = 'test.xml';
        
        $sut = $this->createSuT($expected, $name);
        $context = $this->createMock(ResultInterface::class);
        $url = FarahUrl::createFromReference('farah://test@test?value=sample');
        $context->method('createRealUrl')->willReturn($url->withFragment('xml'));
        
        $actual = $sut->buildDOMWriter($context)->toDocument();
        
        $this->assertThat($actual, new DOMNodeEqualTo((new DOMHelper())->parse($expected)));
        $this->assertSame((string) $url, $actual->documentURI);
    }
    
    #[Test]
    public function test_buildDOMWriter_usesFileWriter(): void {
        $expected = new AllWriterMock();
        $context = $this->createMock(ResultInterface::class);
        $sut = new FileWriterStreamBuilder($expected, 'test');
        
        $actual = $sut->buildDOMWriter($context);
        
        $this->assertThat($actual, new IsIdentical($expected));
    }
    
    #[Test]
    public function test_buildStreamFileName(): void {
        $content = 'test content';
        $expected = 'test';
        
        $sut = $this->createSuT($content, $expected);
        $context = $this->createMock(ResultInterface::class);
        
        $actual = $sut->buildStreamFileName($context);
        
        $this->assertThat($actual, new IsIdentical($expected));
    }
    
    #[Test]
    public function test_buildStreamCharset(): void {
        $content = 'test content';
        $name = 'test';
        
        $sut = $this->createSuT($content, $name);
        $context = $this->createMock(ResultInterface::class);
        
        $this->assertThat($sut->buildStreamCharset($context), new IsIdentical('UTF-8'));
    }
    
    #[Test]
    public function test_buildStreamFileStatistics(): void {
        $content = 'test content';
        $name = 'test';
        
        $sut = $this->createSuT($content, $name);
        $context = $this->createMock(ResultInterface::class);
        
        $this->assertThat($sut->buildStreamFileStatistics($context), new IsIdentical(stat($this->file->getRealPath())));
    }
    
    #[Test]
    public function test_buildStreamMimeType(): void {
        $content = 'test content';
        $name = 'test.txt';
        
        $sut = $this->createSuT($content, $name);
        $context = $this->createMock(ResultInterface::class);
        
        $this->assertThat($sut->buildStreamMimeType($context), new IsIdentical('text/plain'));
    }
    
    #[Test]
    public function test_buildStreamIsBufferable(): void {
        $content = 'test content';
        $name = 'test.txt';
        
        $sut = $this->createSuT($content, $name);
        $context = $this->createMock(ResultInterface::class);
        
        $this->assertThat($sut->buildStreamIsBufferable($context), new IsTrue());
    }
    
    #[Test]
    public function test_buildStreamHash(): void {
        $content = 'test content';
        $name = 'test.txt';
        
        $sut = $this->createSuT($content, $name);
        $context = $this->createMock(ResultInterface::class);
        
        $this->assertThat($sut->buildStreamHash($context), new IsIdentical(md5_file($this->file->getRealPath())));
    }
    
    #[Test]
    public function test_buildStringWriter(): void {
        $content = 'test content';
        $name = 'test.txt';
        
        $sut = $this->createSuT($content, $name);
        $context = $this->createMock(ResultInterface::class);
        
        $actual = $sut->buildStringWriter($context)->toString();
        
        $this->assertThat($actual, new IsIdentical($content));
    }
    
    #[Test]
    public function test_buildStringWriter_usesFileWriter(): void {
        $expected = new AllWriterMock();
        $context = $this->createMock(ResultInterface::class);
        $sut = new FileWriterStreamBuilder($expected, 'test');
        
        $actual = $sut->buildStringWriter($context);
        
        $this->assertThat($actual, new IsIdentical($expected));
    }
    
    #[Test]
    public function test_buildStreamWriter(): void {
        $content = 'test content';
        $name = 'test.txt';
        
        $sut = $this->createSuT($content, $name);
        $context = $this->createMock(ResultInterface::class);
        
        $actual = (string) $sut->buildStreamWriter($context)->toStream();
        
        $this->assertThat($actual, new IsIdentical($content));
    }
    
    #[Test]
    public function test_buildStreamWriter_usesFileWriter(): void {
        $expected = new AllWriterMock();
        $context = $this->createMock(ResultInterface::class);
        $sut = new FileWriterStreamBuilder($expected, 'test');
        
        $actual = $sut->buildStreamWriter($context);
        
        $this->assertThat($actual, new IsIdentical($expected));
    }
    
    #[Test]
    public function test_toFile(): void {
        $content = 'test content';
        $name = 'test.txt';
        
        $sut = $this->createSuT($content, $name);
        
        $actual = $sut->toFile();
        
        $this->assertThat($actual, new IsIdentical($this->file));
    }
}
