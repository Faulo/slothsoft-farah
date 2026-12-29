<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\Files;

use DOMDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Executable\ExecutableInterface;
use Slothsoft\Farah\Module\Result\ResultInterface;
use SplFileInfo;

/**
 * Base64FileResultBuilderTest
 *
 * @see Base64FileResultBuilder
 *
 * @internal
 */
final class Base64FileResultBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(Base64FileResultBuilder::class), "Failed to load class 'Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\Files\Base64FileResultBuilder'!");
    }
    
    /** @return iterable<string, array{string}> */
    public static function fileContents(): iterable {
        yield 'empty file' => [''];
        yield 'text file' => ['Hello <world> & goodbye'];
    }
    
    #[Test]
    #[DataProvider('fileContents')]
    public function testReadsFileContents(string $contents): void {
        $file = temp_file(__METHOD__);
        file_put_contents($file, $contents);
        try {
            $url = FarahUrl::createFromReference('farah://test@test?value=sample#xml');
            $type = FarahUrlStreamIdentifier::createXml();
            $builder = new Base64FileResultBuilder($url, new SplFileInfo($file));
            $context = $this->createMock(ExecutableInterface::class);
            $streamBuilder = $builder->buildResultStrategies($context, $type)->streamBuilder;
            $document = $streamBuilder->buildDOMWriter($this->createMock(ResultInterface::class))->toDocument();
            
            $this->assertSame('base64', $document->documentElement?->tagName);
            $this->assertSame(base64_encode($contents), $document->documentElement->textContent);
        } finally {
            unlink($file);
        }
    }
    
    #[Test]
    public function testMissingFileThrows(): void {
        $file = temp_file(__METHOD__);
        $builder = new Base64FileResultBuilder(FarahUrl::createFromReference('farah://test@test'), new SplFileInfo($file));
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Unable to read contents of "' . $file . '".');
        $builder->toElement(new DOMDocument());
    }
    
}
