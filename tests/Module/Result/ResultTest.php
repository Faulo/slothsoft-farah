<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Result;

use DOMDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\IO\Writable\Delegates\DOMWriterFromDocumentDelegate;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Executable\ExecutableInterface;
use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\StreamBuilderStrategyInterface;

/**
 * ResultTest
 *
 * @see Result
 *
 * @internal
 */
final class ResultTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(Result::class), 'Failed to load class ' . Result::class . '.');
    }
    
    /** @param array{mtime?: int, size?: int, ...<array-key, int>} $statistics */
    private function createResultWithStatistics(array $statistics): Result {
        $builder = $this->createMock(StreamBuilderStrategyInterface::class);
        $builder->method('buildStreamFileStatistics')->willReturn($statistics);
        return new Result($this->createMock(ExecutableInterface::class), FarahUrlStreamIdentifier::createEmpty(), new ResultStrategies($builder));
    }
    
    /** @return iterable<string, array{array{size?: int}, int}> */
    public static function fileSizes(): iterable {
        yield 'unknown' => [[], 0];
        yield 'empty file' => [['size' => 0], 0];
        yield 'native integer' => [['size' => 42], 42];
        yield 'negative size' => [['size' => -1], 0];
        yield 'integer limit' => [['size' => PHP_INT_MAX], PHP_INT_MAX];
    }
    
    /**
     * @param array{size?: int} $statistics
     */
    #[Test]
    #[DataProvider('fileSizes')]
    public function testFileSizeFitsInteger(array $statistics, int $expected): void {
        $this->assertSame($expected, $this->createResultWithStatistics($statistics)->lookupFileSize());
    }
    
    #[Test]
    public function testAdditionalFileStatisticsArePreserved(): void {
        $statistics = ['size' => 42, 'mtime' => 123, 'mode' => 0100644];
        $result = $this->createResultWithStatistics($statistics);
        $this->assertSame($statistics, $result->lookupFileStatistics());
        $this->assertSame(123, $result->lookupFileChangeTime());
    }
    
    #[Test]
    public function testDocumentUriBelongsToResultWithoutChangingSharedSource(): void {
        $source = new DOMDocument();
        $source->loadXML('<source/>');
        $source->documentURI = 'file:///shared.xml';
        $builder = $this->createMock(StreamBuilderStrategyInterface::class);
        $builder->method('buildDOMWriter')->willReturn(new DOMWriterFromDocumentDelegate(static fn() => $source));
        $builder->method('buildStreamIsBufferable')->willReturn(true);
        foreach (['first', 'second'] as $name) {
            $url = FarahUrl::createFromReference('farah://slothsoft@farah/' . $name . '?value=1#xml');
            $owner = $this->createMock(ExecutableInterface::class);
            $owner->method('createRealUrl')->willReturn($url);
            $result = new Result($owner, $url->getStreamIdentifier(), new ResultStrategies($builder));
            $document = $result->lookupDOMWriter()->toDocument();
            $this->assertSame((string) $url, $document->documentURI);
            $this->assertNotSame($source, $document);
            $this->assertSame($document, $result->lookupDOMWriter()->toDocument());
        }
        $this->assertSame('file:///shared.xml', $source->documentURI);
    }
}
