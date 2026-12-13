<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\FarahUrl;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use stdClass;
use Stringable;
use UnexpectedValueException;

/**
 * FarahUrlArgumentsTest
 *
 * @see FarahUrlArguments
 *
 * @internal
 */
final class FarahUrlArgumentsTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FarahUrlArguments::class), "Failed to load class 'Slothsoft\Farah\FarahUrl\FarahUrlArguments'!");
    }
    
    /**
     * @param array<mixed> $_inputArray
     * @param array<mixed> $_normalizedArray
     */
    #[Test]
    #[DataProvider('roundTripProvider')]
    #[RunInSeparateProcess]
    public function testQuerySerializesToNormalizedQuery(string $inputQuery, array $_inputArray, string $normalizedQuery, array $_normalizedArray): void {
        $this->assertSame($normalizedQuery, (string) FarahUrlArguments::createFromQuery($inputQuery));
    }
    
    /**
     * @param array<mixed> $_inputArray
     * @param array<mixed> $normalizedArray
     */
    #[Test]
    #[DataProvider('roundTripProvider')]
    #[RunInSeparateProcess]
    public function testQueryParsesToNormalizedArray(string $inputQuery, array $_inputArray, string $_normalizedQuery, array $normalizedArray): void {
        $this->assertSame($normalizedArray, FarahUrlArguments::createFromQuery($inputQuery)->getValueList());
    }
    
    /**
     * @param array<mixed> $inputArray
     * @param array<mixed> $_normalizedArray
     */
    #[Test]
    #[DataProvider('roundTripProvider')]
    #[RunInSeparateProcess]
    public function testValueListSerializesToNormalizedQuery(string $_inputQuery, array $inputArray, string $normalizedQuery, array $_normalizedArray): void {
        $this->assertSame($normalizedQuery, (string) FarahUrlArguments::createFromValueList($inputArray));
    }
    
    /**
     * @param array<mixed> $inputArray
     * @param array<mixed> $normalizedArray
     */
    #[Test]
    #[DataProvider('roundTripProvider')]
    #[RunInSeparateProcess]
    public function testValueListNormalizesToArray(string $_inputQuery, array $inputArray, string $_normalizedQuery, array $normalizedArray): void {
        $this->assertSame($normalizedArray, FarahUrlArguments::createFromValueList($inputArray)->getValueList());
    }
    
    /**
     * @param array<mixed> $_inputArray
     * @param array<mixed> $_normalizedArray
     */
    #[Test]
    #[DataProvider('roundTripProvider')]
    #[RunInSeparateProcess]
    public function testNormalizedQuerySerializesToItself(string $_inputQuery, array $_inputArray, string $normalizedQuery, array $_normalizedArray): void {
        $this->assertSame($normalizedQuery, (string) FarahUrlArguments::createFromQuery($normalizedQuery));
    }
    
    /**
     * @param array<mixed> $_inputArray
     * @param array<mixed> $normalizedArray
     */
    #[Test]
    #[DataProvider('roundTripProvider')]
    #[RunInSeparateProcess]
    public function testNormalizedQueryParsesToNormalizedArray(string $_inputQuery, array $_inputArray, string $normalizedQuery, array $normalizedArray): void {
        $this->assertSame($normalizedArray, FarahUrlArguments::createFromQuery($normalizedQuery)->getValueList());
    }
    
    /**
     * @param array<mixed> $_inputArray
     * @param array<mixed> $normalizedArray
     */
    #[Test]
    #[DataProvider('roundTripProvider')]
    #[RunInSeparateProcess]
    public function testNormalizedArraySerializesToNormalizedQuery(string $_inputQuery, array $_inputArray, string $normalizedQuery, array $normalizedArray): void {
        $this->assertSame($normalizedQuery, (string) FarahUrlArguments::createFromValueList($normalizedArray));
    }
    
    /**
     * @param array<mixed> $_inputArray
     * @param array<mixed> $normalizedArray
     */
    #[Test]
    #[DataProvider('roundTripProvider')]
    #[RunInSeparateProcess]
    public function testNormalizedArrayKeepsItsValues(string $_inputQuery, array $_inputArray, string $_normalizedQuery, array $normalizedArray): void {
        $this->assertSame($normalizedArray, FarahUrlArguments::createFromValueList($normalizedArray)->getValueList());
    }
    
    /**
     * Each row contains an input query, input array, normalized query, and normalized array.
     *
     * @return iterable<string, array{string, array<mixed>, string, array<mixed>}>
     */
    public static function roundTripProvider(): iterable {
        yield 'empty query' => [
            '',
            [],
            '',
            []
        ];
        yield 'empty array is omitted' => [
            '',
            ['items' => []],
            '',
            []
        ];
        yield 'array containing only empty arrays is omitted' => [
            '',
            ['filter' => ['items' => []]],
            '',
            []
        ];
        yield 'empty nested array is omitted alongside a value' => [
            'filter[name]=Alpha',
            ['filter' => ['items' => [], 'name' => 'Alpha']],
            'filter[name]=Alpha',
            ['filter' => ['name' => 'Alpha']]
        ];
        yield 'build query' => [
            'hello=world',
            ['hello' => 'world'],
            'hello=world',
            ['hello' => 'world']
        ];
        yield 'numeric zero name' => [
            '0=value',
            [0 => 'value'],
            '0=value',
            [0 => 'value']
        ];
        yield 'negative numeric name' => [
            '-1=value',
            [-1 => 'value'],
            '-1=value',
            [-1 => 'value']
        ];
        yield 'numeric name with nested list' => [
            '0%5Bitems%5D%5B%5D=a&0%5Bitems%5D%5B%5D=b',
            [0 => ['items' => ['a', 'b']]],
            '0[items][]=a&0[items][]=b',
            [0 => ['items' => ['a', 'b']]]
        ];
        yield 'leading zero name stays distinct' => [
            '01=value',
            ['01' => 'value'],
            '01=value',
            ['01' => 'value']
        ];
        yield 'empty string does not emit equal sign' => [
            'b=&a',
            ['b' => '', 'a' => null],
            'a&b',
            ['a' => '', 'b' => '']
        ];
        yield 'args are sorted' => [
            'b=1&a=2',
            ['b' => 1, 'a' => 2],
            'a=2&b=1',
            ['a' => '2', 'b' => '1']
        ];
        yield 'zero string stays distinct from empty string' => [
            'zero=0&empty=',
            ['zero' => '0', 'empty' => ''],
            'empty&zero=0',
            ['empty' => '', 'zero' => '0']
        ];
        yield 'spaces and literal plus signs' => [
            'name=hello+world&literal=a%2bb',
            ['name' => 'hello world', 'literal' => 'a+b'],
            'literal=a%2Bb&name=hello%20world',
            ['literal' => 'a+b', 'name' => 'hello world']
        ];
        yield 'escaped delimiters' => [
            'value=%26%3D%23%25',
            ['value' => '&=#%'],
            'value=%26%3D%23%25',
            ['value' => '&=#%']
        ];
        yield 'UTF-8 values' => [
            'name=café',
            ['name' => 'café'],
            'name=caf%C3%A9',
            ['name' => 'café']
        ];
        yield 'repeated scalar name' => [
            'key=first&key=last',
            ['key' => 'last'],
            'key=last',
            ['key' => 'last']
        ];
        yield 'multi-dimensional args' => [
            'search-query%5Bcost%5D%5B%5D=W&search-query[cost][]=U&search-query[cost][]=B',
            ['search-query' => ['cost' => ['W', 'U', 'B']]],
            'search-query[cost][]=W&search-query[cost][]=U&search-query[cost][]=B',
            ['search-query' => ['cost' => ['W', 'U', 'B']]]
        ];
        yield 'nested keys are sorted' => [
            'filter[type]=Card&filter[name]=Alpha',
            ['filter' => ['type' => 'Card', 'name' => 'Alpha']],
            'filter[name]=Alpha&filter[type]=Card',
            ['filter' => ['name' => 'Alpha', 'type' => 'Card']]
        ];
        yield 'explicit sequential list indices' => [
            'items[0]=second&items[1]=first',
            ['items' => ['second', 'first']],
            'items[]=second&items[]=first',
            ['items' => ['second', 'first']]
        ];
        yield 'list containing only an empty string is preserved' => [
            'items[]',
            ['items' => [null]],
            'items[]',
            ['items' => ['']]
        ];
        yield 'list with an empty value' => [
            'items[]=&items[]=value',
            ['items' => ['', 'value']],
            'items[]&items[]=value',
            ['items' => ['', 'value']]
        ];
        yield 'sparse and nested lists' => [
            'items[8]=c&items[0][]=a&items[2][]=b',
            ['items' => [8 => 'c', 0 => ['a'], 2 => ['b']]],
            'items[0][]=a&items[2][]=b&items[8]=c',
            ['items' => [0 => ['a'], 2 => ['b'], 8 => 'c']]
        ];
        yield 'nested list entries stay grouped' => [
            'items[0][0]=a&items[0][1]=b',
            ['items' => [['a', 'b']]],
            'items[0][]=a&items[0][]=b',
            ['items' => [['a', 'b']]]
        ];
    }
    
    #[Test]
    public function testCreateFromMany(): void {
        $data1 = [
            'a' => 'b'
        ];
        $data2 = [
            'c' => 'd'
        ];
        $data3 = [
            'c' => 'e'
        ];
        
        $args1 = FarahUrlArguments::createFromValueList($data1);
        $args2 = FarahUrlArguments::createFromValueList($data2);
        $args3 = FarahUrlArguments::createFromValueList($data3);
        
        $expected = FarahUrlArguments::createFromValueList($data1 + $data2 + $data3);
        $calculated = FarahUrlArguments::createFromMany($args1, $args2, $args3);
        $this->assertEquals($expected, $calculated);
    }
    
    #[Test]
    public function testWithSameArgument(): void {
        $data = [
            'a' => '1'
        ];
        
        $url1 = FarahUrlArguments::createFromValueList($data);
        $url2 = $url1->withArgument('a', '1');
        
        $this->assertSame($url2, $url1);
    }
    
    #[Test]
    public function testWithDifferentArgument(): void {
        $data = [
            'a' => '1'
        ];
        
        $url1 = FarahUrlArguments::createFromValueList($data);
        $url2 = $url1->withArgument('a', '2');
        
        $this->assertNotSame($url2, $url1);
        $this->assertEquals('1', $url1->get('a'));
        $this->assertEquals('2', $url2->get('a'));
    }
    
    #[Test]
    public function testWithDifferentArguments(): void {
        $data = [
            'a' => '1'
        ];
        
        $url1 = FarahUrlArguments::createFromValueList($data);
        $url2 = $url1->withArgument('b', '2');
        
        $this->assertNotSame($url2, $url1);
        $this->assertEquals('1', $url1->get('a'));
        $this->assertFalse($url1->has('b'));
        $this->assertEquals('1', $url2->get('a'));
        $this->assertEquals('2', $url2->get('b'));
    }
    
    #[Test]
    public function testWithoutSameArgument(): void {
        $data = [
            'a' => '1'
        ];
        
        $url1 = FarahUrlArguments::createFromValueList($data);
        $url2 = $url1->withoutArgument('a');
        
        $this->assertNotSame($url2, $url1);
        $this->assertEquals('1', $url1->get('a'));
        $this->assertFalse($url2->has('a'));
    }
    
    #[Test]
    public function testWithoutDifferentArgument(): void {
        $data = [
            'a' => '1'
        ];
        
        $url1 = FarahUrlArguments::createFromValueList($data);
        $url2 = $url1->withoutArgument('b');
        
        $this->assertSame($url2, $url1);
    }
    
    #[Test]
    public function testAbsentAndEmptyQueryValues(): void {
        $args = FarahUrlArguments::createFromQuery('key');
        
        $this->assertSame('', $args->get('key', 'fallback'));
        $this->assertNull($args->get('missing'));
        $this->assertSame('value', $args->get('missing', 'value'));
    }
    
    #[Test]
    #[DataProvider('nativeValues')]
    public function testNativeValuesHaveCanonicalQueryIdentity(mixed $value, string $query, mixed $normalized): void {
        $args = FarahUrlArguments::createFromValueList(['value' => $value]);
        
        $this->assertSame($query, (string) $args);
        $this->assertSame(['value' => $normalized], $args->getValueList());
        $this->assertSame($args, FarahUrlArguments::createFromQuery($query));
        $this->assertSame($args, FarahUrlArguments::createEmpty()->withArgument('value', $value));
    }
    
    /** @return iterable<string, array{mixed, string, mixed}> */
    public static function nativeValues(): iterable {
        yield 'integer' => [10, 'value=10', '10'];
        yield 'false' => [false, 'value', ''];
        yield 'true' => [true, 'value=1', '1'];
        yield 'null' => [null, 'value', ''];
        $negativeZero = (string) -0.0;
        yield 'negative zero' => [-0.0, 'value=' . rawurlencode($negativeZero), $negativeZero];
        $preciseFloat = (string) 1.000000000000001;
        yield 'float uses runtime precision' => [1.000000000000001, 'value=' . rawurlencode($preciseFloat), $preciseFloat];
        yield 'string-backed enum' => [ESerializedArgumentMode::Active, 'value=active', 'active'];
        yield 'integer-backed enum' => [ESerializedArgumentNumber::Seven, 'value=7', '7'];
        yield 'nested values' => [
            ['mode' => ESerializedArgumentMode::Active, 'number' => ESerializedArgumentNumber::Seven, 'optional' => null],
            'value[mode]=active&value[number]=7&value[optional]',
            ['mode' => 'active', 'number' => '7', 'optional' => '']
        ];
    }
    
    #[Test]
    public function testNestedStringableValuesUseTheirStringRepresentation(): void {
        $value = new class implements Stringable {
            public function __toString(): string {
                return 'custom value';
            }
        };
        $args = FarahUrlArguments::createFromValueList(['value' => ['name' => $value]]);
        
        $this->assertSame('value[name]=custom%20value', (string) $args);
        $this->assertSame(['value' => ['name' => 'custom value']], $args->getValueList());
        $this->assertSame($args, FarahUrlArguments::createFromQuery((string) $args));
    }
    
    /**
     * @param 'object'|'unit enum'|'resource' $type
     */
    #[Test]
    #[DataProvider('unsupportedTypes')]
    public function testUnsupportedNestedValuesAreRejected(string $type): void {
        $value = match ($type) {
            'object' => new stdClass(),
            'unit enum' => ESerializedArgumentUnit::Unsupported,
            'resource' => fopen('php://temp', 'w+')
        };
        
        try {
            $this->expectException(UnexpectedValueException::class);
            $this->expectExceptionMessage("Cannot serialize query argument 'child' of type " . get_debug_type($value));
            FarahUrlArguments::createFromValueList(['value' => ['child' => $value]]);
        } finally {
            if (is_resource($value)) {
                fclose($value);
            }
        }
    }
    
    /** @return iterable<string, array{string}> */
    public static function unsupportedTypes(): iterable {
        yield 'object' => ['object'];
        yield 'unit enum' => ['unit enum'];
        yield 'resource' => ['resource'];
    }
}

enum ESerializedArgumentMode: string {
    case Active = 'active';
}

enum ESerializedArgumentNumber: int {
    case Seven = 7;
}

enum ESerializedArgumentUnit {
    case Unsupported;
}

