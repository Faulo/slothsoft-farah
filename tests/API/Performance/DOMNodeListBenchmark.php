<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\API\Performance;

use DOMDocument;
use DOMNodeList;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Constraint\IsEqual;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\DOMHelper;
use UnexpectedValueException;

/**
 * DOMNodeListBenchmark
 *
 * @see DOMNodeList
 * @see DOMDocument::getElementsByTagName()
 * @see \DOMXPath::evaluate()
 * @see \DOMXPath::query()
 *
 * @internal
 */
final class DOMNodeListBenchmark extends TestCase {
    
    private const WARMUP = 100;
    
    private const ITERATIONS = 500;
    
    /**
     * @param DOMNodeList<\DOMNode|\DOMNameSpaceNode> $source
     * @return array<int, \DOMNode|\DOMNameSpaceNode>
     */
    private static function foreach_DOMNodeList(DOMNodeList $source): array {
        $result = [];
        foreach ($source as $node) {
            $result[] = $node;
        }
        return $result;
    }
    
    /**
     * @param DOMNodeList<\DOMNode|\DOMNameSpaceNode> $source
     * @return array<int, \DOMNode|\DOMNameSpaceNode>
     */
    private static function iterator_to_array_DOMNodeList(DOMNodeList $source): array {
        return iterator_to_array($source);
    }
    
    /**
     * @param DOMNodeList<\DOMNode|\DOMNameSpaceNode> $source
     * @return array<int, \DOMNode|\DOMNameSpaceNode|null>
     */
    private static function generator_DOMNodeList(DOMNodeList $source): array {
        return iterator_to_array(self::yield_items($source));
    }
    
    /**
     * @param DOMNodeList<\DOMNode|\DOMNameSpaceNode> $source
     * @return iterable<\DOMNode|\DOMNameSpaceNode|null>
     */
    private static function yield_items(DOMNodeList $source): iterable {
        for ($i = 0, $j = $source->length; $i < $j; $i++) {
            yield $source->item($i);
        }
    }
    
    /**
     * @param DOMNodeList<\DOMNode|\DOMNameSpaceNode> $source
     * @return array<int, \DOMNode|\DOMNameSpaceNode>
     */
    private static function spread_DOMNodeList(DOMNodeList $source): array {
        return [
            ...$source
        ];
    }
    
    /**
     * @param DOMNodeList<\DOMNode|\DOMNameSpaceNode> $source
     * @return list<int>
     */
    private static function stub_DOMNodeList(DOMNodeList $source): array {
        return range(1, $source->length);
    }
    
    /**
     * @return iterable<array{0: string, 1?: string|null}>
     */
    public static function searchProvider(): iterable {
        yield 'all elements' => [
            '*'
        ];
        
        yield 'schema elements' => [
            '*',
            DOMHelper::NS_XSD
        ];
        
        yield 'versioning elements' => [
            '*',
            DOMHelper::NS_SCHEMA_VERSIONING
        ];
    }
    
    #[Test]
    #[DataProvider('searchProvider')]
    public function test_getElementsByTagName(string $tag, ?string $ns = null): void {
        $methods = [];
        $methods['stub'] = self::stub_DOMNodeList(...);
        $methods['foreach'] = self::foreach_DOMNodeList(...);
        $methods['iterator_to_array'] = self::iterator_to_array_DOMNodeList(...);
        $methods['generator'] = self::generator_DOMNodeList(...);
        
        $document = DOMHelper::loadDocument('farah://slothsoft@farah/schema/module/1.1');
        $source = $ns === null ? $document->getElementsByTagName($tag) : $document->getElementsByTagNameNS($ns, $tag);
        $this->assertInstanceOf(DOMNodeList::class, $source);
        $expected = $source->length;
        
        $results = [];
        foreach ($methods as $id => $method) {
            for ($i = 0; $i < self::WARMUP; $i++) {
                $method($source);
            }
            
            $start = hrtime(true);
            for ($i = 0; $i < self::ITERATIONS; $i++) {
                assert(count($method($source)) === $expected);
            }
            $result = hrtime(true) - $start;
            
            $results[$id] = $result;
        }
        
        printf('%sDOMDocument::getElementsByTagName(%s) benchmark (%d nodes):%s', PHP_EOL, $tag, $expected, PHP_EOL);
        foreach ($results as $id => $result) {
            printf(' %s: %.2f ms%s', $id, $result / 1_000_000, PHP_EOL);
        }
    }
    
    #[Test]
    #[DataProvider('searchProvider')]
    public function test_evaluate(string $tag, ?string $ns = null): void {
        $methods = [];
        $methods['stub'] = self::stub_DOMNodeList(...);
        $methods['spread'] = self::spread_DOMNodeList(...);
        $methods['foreach'] = self::foreach_DOMNodeList(...);
        $methods['iterator_to_array'] = self::iterator_to_array_DOMNodeList(...);
        $methods['generator'] = self::generator_DOMNodeList(...);
        
        $document = DOMHelper::loadDocument('farah://slothsoft@farah/schema/module/1.1');
        $xpath = DOMHelper::loadXPath($document);
        if ($ns === null) {
            $query = $tag === '*' ? '//*' : "//*:$tag";
        } else {
            $xpath->registerNamespace('test', $ns);
            $query = "//test:$tag";
        }
        $source = $xpath->evaluate($query);
        $this->assertInstanceOf(DOMNodeList::class, $source);
        $expected = $source->length;
        
        $results = [];
        foreach ($methods as $id => $method) {
            for ($i = 0; $i < self::WARMUP; $i++) {
                $method($source);
            }
            
            $start = hrtime(true);
            for ($i = 0; $i < self::ITERATIONS; $i++) {
                assert(count($method($source)) === $expected);
            }
            $result = hrtime(true) - $start;
            
            $results[$id] = $result;
        }
        
        printf('%sDOMXPath::evaluate(%s) benchmark (%d nodes):%s', PHP_EOL, $query, $expected, PHP_EOL);
        foreach ($results as $id => $result) {
            printf(' %s: %.2f ms%s', $id, $result / 1_000_000, PHP_EOL);
        }
    }
    
    #[Test]
    #[DataProvider('searchProvider')]
    public function test_query(string $tag, ?string $ns = null): void {
        $methods = [];
        $methods['stub'] = self::stub_DOMNodeList(...);
        $methods['spread'] = self::spread_DOMNodeList(...);
        $methods['foreach'] = self::foreach_DOMNodeList(...);
        $methods['iterator_to_array'] = self::iterator_to_array_DOMNodeList(...);
        $methods['generator'] = self::generator_DOMNodeList(...);
        
        $document = DOMHelper::loadDocument('farah://slothsoft@farah/schema/module/1.1');
        $xpath = DOMHelper::loadXPath($document);
        if ($ns === null) {
            $query = $tag === '*' ? '//*' : "//*:$tag";
        } else {
            $xpath->registerNamespace('test', $ns);
            $query = "//test:$tag";
        }
        $source = $xpath->query($query);
        $this->assertInstanceOf(DOMNodeList::class, $source);
        $expected = $source->length;
        
        $results = [];
        foreach ($methods as $id => $method) {
            for ($i = 0; $i < self::WARMUP; $i++) {
                $method($source);
            }
            
            $start = hrtime(true);
            for ($i = 0; $i < self::ITERATIONS; $i++) {
                assert(count($method($source)) === $expected);
            }
            $result = hrtime(true) - $start;
            
            $results[$id] = $result;
        }
        
        printf('%sDOMXPath::query(%s) benchmark (%d nodes):%s', PHP_EOL, $query, $expected, PHP_EOL);
        foreach ($results as $id => $result) {
            printf(' %s: %.2f ms%s', $id, $result / 1_000_000, PHP_EOL);
        }
    }
    
    #[Test]
    #[DataProvider('isLiveProvider')]
    public function test_DOMNodeList_isLive(string $mode, bool $remove, int $expected): void {
        $document = new DOMDocument();
        $node = $document->createElement('root');
        $document->appendChild($node);
        
        $result = match ($mode) {
            'getElementsByTagName' => $document->getElementsByTagName('root'),
            'evaluate' => DOMHelper::loadXPath($document)->evaluate('.//root', $document),
            'query' => DOMHelper::loadXPath($document)->query('.//root', $document),
            default => throw new UnexpectedValueException("Unknown DOMNodeList mode: $mode")
        };
        
        if ($remove) {
            $document->removeChild($node);
        }
        
        $this->assertThat($result->length, new IsEqual($expected));
    }
    
    /**
     * @return iterable<array{0: string, 1: bool, 2: int}>
     */
    public static function isLiveProvider(): iterable {
        yield 'getElementsByTagName, as-is' => [
            'getElementsByTagName',
            false,
            1
        ];
        
        yield 'getElementsByTagName, remove' => [
            'getElementsByTagName',
            true,
            0
        ];
        
        yield 'evaluate, as-is' => [
            'evaluate',
            false,
            1
        ];
        
        yield 'evaluate, remove' => [
            'evaluate',
            true,
            1
        ];
        
        yield 'query, as-is' => [
            'query',
            false,
            1
        ];
        
        yield 'query, remove' => [
            'query',
            true,
            1
        ];
    }
}
