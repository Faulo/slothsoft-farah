<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use DOMDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;

/**
 * SitemapJsonBuilderTest
 *
 * @see SitemapJsonBuilder
 *
 * @internal
 */
final class SitemapJsonBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(SitemapJsonBuilder::class), "Failed to load class 'Slothsoft\Farah\Internal\SitemapJsonBuilder'!");
    }
    
    /** @return iterable<string, array{string|null, list<string>}> */
    public static function sitemapDocuments(): iterable {
        yield 'empty document' => [null, []];
        yield 'page order' => ['<domain uri="/"><page uri="/first/"/><page uri="/second/"/></domain>', ['/', '/first/', '/second/']];
    }
    
    /**
     * @param list<string> $expected
     */
    #[Test]
    #[DataProvider('sitemapDocuments')]
    public function testSerializesSitemapUris(?string $xml, array $expected): void {
        $document = new DOMDocument();
        if ($xml !== null) {
            $document->loadXML($xml);
        }
        $writer = $this->createMock(DOMWriterInterface::class);
        $writer->method('toDocument')->willReturn($document);
        $builder = new SitemapJsonBuilder($writer);
        $this->assertSame($expected, json_decode($builder->toString(), true));
    }
    
}