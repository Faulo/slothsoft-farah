<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Schema;

use DOMDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Constraint\IsEqual;
use PHPUnit\Framework\TestCase;

/**
 * SchemaLocatorTest
 *
 * @see SchemaLocator
 *
 * @internal
 */
final class SchemaLocatorTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(SchemaLocator::class), "Failed to load class 'Slothsoft\Farah\Schema\SchemaLocator'!");
    }
    
    #[Test]
    #[DataProvider('provideXmlWithSchema')]
    public function test_findSchemaLocation(string $xml, ?string $expected): void {
        $document = new DOMDocument();
        $document->loadXML($xml);
        
        $sut = new SchemaLocator();
        
        $actual = $sut->findSchemaLocation($document);
        
        self::assertThat($actual, new IsEqual($expected));
    }
    
    /**
     * @return iterable<array{0: string, 1: string|null}>
     */
    public static function provideXmlWithSchema(): iterable {
        yield 'nothing' => [
            '<data/>',
            null
        ];
        
        yield 'default version' => [
            '<data xmlns="http://schema.slothsoft.net/farah/sitemap"/>',
            'farah://slothsoft@farah/schema/sitemap/1.0'
        ];
        
        yield 'explicit version' => [
            '<data xmlns="http://schema.slothsoft.net/farah/sitemap" version="0.1"/>',
            'farah://slothsoft@farah/schema/sitemap/0.1'
        ];
        yield 'sitemap configuration v2' => [
            '<domain xmlns="http://schema.slothsoft.net/farah/sitemap" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:schemaLocation="http://schema.slothsoft.net/farah/sitemap https://schema.slothsoft.net/farah/sitemap/2.0.xsd" version="2.0"/>',
            'farah://slothsoft@farah/schema/sitemap/2.0'
        ];
        yield 'runtime sitemap v1' => [
            '<domain xmlns="http://schema.slothsoft.net/farah/runtime-sitemap" version="1.0" title="example.test" uri="/" url="https://example.test/"/>',
            'farah://slothsoft@farah/schema/runtime-sitemap/1.0'
        ];
        
        yield 'unknown schema' => [
            '<data xmlns="http://www.w3.org/1999/xhtml" version="5.0"/>',
            null
        ];
        
        yield 'schemaLocation' => [
            '<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:noNamespaceSchemaLocation="https://schema.phpunit.de/9.6/phpunit.xsd"/>',
            'https://schema.phpunit.de/9.6/phpunit.xsd'
        ];
        
        yield 'schemaLocation and slothsoft namespace' => [
            '<phpunit xmlns="http://schema.slothsoft.net/farah/sitemap" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:noNamespaceSchemaLocation="https://schema.phpunit.de/8.5/phpunit.xsd"/>',
            'https://schema.phpunit.de/8.5/phpunit.xsd'
        ];
        
        yield 'junit special schema' => [
            '<testsuites/>',
            'farah://slothsoft@schema/schema/junit/1.0'
        ];
    }
}
