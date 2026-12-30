<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\FarahUrl;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Slothsoft\Farah\Exception\MalformedUrlException;

/**
 * FarahUrlPathTest
 *
 * @see FarahUrlPath
 *
 * @internal
 */
final class FarahUrlPathTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FarahUrlPath::class), "Failed to load class 'Slothsoft\Farah\FarahUrl\FarahUrlPath'!");
    }
    
    /**
     * @param list<string> $fragments
     * @param list<string> $_expected
     */
    #[Test]
    #[DataProvider('pathSegmentProvider')]
    #[RunInSeparateProcess]
    public function testFragmentsUseTheCanonicalPath(string $canonicalPath, array $fragments, array $_expected): void {
        $path = FarahUrlPath::createFromSegments($fragments);
        $this->assertSame(FarahUrlPath::createFromString($canonicalPath), $path);
    }
    
    /**
     * @param list<string> $fragments
     * @param list<string> $expected
     */
    #[Test]
    #[DataProvider('pathSegmentProvider')]
    #[RunInSeparateProcess]
    public function testFragmentsProduceCanonicalSegments(string $_canonicalPath, array $fragments, array $expected): void {
        $this->assertSame($expected, FarahUrlPath::createFromSegments($fragments)->getSegments());
    }
    
    /**
     * @return iterable<string, array{string, list<string>, list<string>}>
     */
    public static function pathSegmentProvider(): iterable {
        yield 'empty fragments' => [
            '/',
            [],
            []
        ];
        yield 'empty fragment' => [
            '/',
            [''],
            []
        ];
        yield 'trailing separator' => [
            '/one',
            ['/one/'],
            ['one']
        ];
        yield 'individual segments' => [
            '/a/b',
            ['a', 'b'],
            ['a', 'b']
        ];
        yield 'one fragment with multiple segments' => [
            '/a/b',
            ['a/b'],
            ['a', 'b']
        ];
        yield 'later leading separator keeps earlier fragments' => [
            '/a/b',
            ['a', '/b'],
            ['a', 'b']
        ];
        yield 'normalize backslashes, separators and dot segments' => [
            '/a/c',
            ['a\\./b', '../', '//c'],
            ['a', 'c']
        ];
        yield 'percent-encoded query and fragment delimiters' => [
            '/a%3Fb%23c',
            ['a%3Fb%23c'],
            ['a%3Fb%23c']
        ];
    }
    
    #[Test]
    #[TestWith(['/a?mode=print'])]
    #[TestWith(['/a#xml'])]
    public function testPathRejectsRawQueryAndFragmentDelimiters(string $path): void {
        $this->expectException(MalformedUrlException::class);
        FarahUrlPath::createFromString($path);
    }
    
    #[Test]
    public function testFragmentsCannotTraverseAboveTheRoot(): void {
        $this->expectException(MalformedUrlException::class);
        FarahUrlPath::createFromSegments(['a', '../../b']);
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testRetainedInputReferencesCannotChangeThePath(): void {
        $name = 'original';
        $path = FarahUrlPath::createFromSegments([&$name]);
        $name = 'changed';
        
        $this->assertSame(['original'], $path->getSegments());
    }
}
