<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\FarahUrl;

use Ds\Map;
use Ds\Set;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Constraint\IsEqual;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\FileSystem;
use Slothsoft\Farah\Exception\IncompleteUrlException;
use Slothsoft\Farah\Exception\MalformedUrlException;
use Slothsoft\Farah\Exception\ProtocolNotSupportedException;
use Slothsoft\FarahTesting\TestUtils;

/**
 * FarahUrlTest
 *
 * @see FarahUrl
 *
 * @internal
 */
final class FarahUrlTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FarahUrl::class), "Failed to load class 'Slothsoft\Farah\FarahUrl\FarahUrl'!");
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testAssetHrefIncludesQueryAndStreamWithoutResolvingTheAsset(): void {
        $url = FarahUrl::createFromReference('farah://example@downloads/api/build?branch=feature%2Fski%2Btest#json');
        $this->assertSame('/example@downloads/api/build?branch=feature%2Fski%2Btest#json', (string) $url->toAssetHref());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testQueryArgumentsAccessorPreservesParsedValuesAndLegacyAlias(): void {
        $url = FarahUrl::createFromReference('farah://slothsoft@farah/asset?empty&query[name]=font&query[formats][2]=woff2#xml');
        $arguments = $url->getQueryArguments();
        
        $this->assertSame([
            'empty' => '',
            'query' => ['formats' => [2 => 'woff2'], 'name' => 'font']
        ], $arguments->getValueList());
        $this->assertSame($url->getQuery(), (string) $arguments);
        $this->assertSame($arguments, $url->getArguments());
        $this->assertSame($arguments, $url->getQueryArguments());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testCachedAbsoluteReferenceKeepsItsOwnComponents(): void {
        $url = FarahUrl::createFromComponents('slothsoft@farah', '/asset', 'mode=print', 'xml');
        $context = FarahUrl::createFromComponents('other@module', '/base', 'lang=en', 'html');
        
        $this->assertSame($url, FarahUrl::createFromReference((string) $url, $context));
    }
    
    #[Test]
    #[TestWith(['', 'farah://slothsoft@farah/a/b?lang=en'])]
    #[TestWith(['#dom', 'farah://slothsoft@farah/a/b?lang=en#dom'])]
    #[TestWith(['?mode=print', 'farah://slothsoft@farah/a/b?mode=print'])]
    #[TestWith(['?', 'farah://slothsoft@farah/a/b'])]
    #[TestWith(['child', 'farah://slothsoft@farah/a/b/child'])]
    #[TestWith(['.', 'farah://slothsoft@farah/a/b'])]
    #[TestWith(['/other', 'farah://slothsoft@farah/other'])]
    #[TestWith(['//other', 'farah://slothsoft@other/'])]
    #[TestWith(['farah://slothsoft@other/asset?mode=print', 'farah://slothsoft@other/asset?mode=print'])]
    #[RunInSeparateProcess]
    public function testReferenceInheritsOnlyApplicableContextComponents(string $reference, string $expected): void {
        $context = FarahUrl::createFromReference('farah://slothsoft@farah/a/b?lang=en#xml');
        
        $this->assertSame($expected, (string) FarahUrl::createFromReference($reference, $context));
    }
    
    #[Test]
    #[TestWith(['/a'])]
    #[TestWith(['/a/'])]
    #[RunInSeparateProcess]
    public function testChildReferenceUsesTheWholeBasePath(string $basePath): void {
        $context = FarahUrl::createFromComponents('slothsoft@farah', $basePath);
        
        $this->assertSame('/a/child', FarahUrl::createFromReference('child', $context)->getPath());
    }
    
    #[Test]
    #[DataProvider('malformedUrlProvider')]
    public function testMalformedUrlParsing(string $ref): void {
        $this->expectException(MalformedUrlException::class);
        FarahUrl::createFromReference($ref);
    }
    
    /**
     * @return iterable<array{0: string}>
     */
    public static function malformedUrlProvider(): iterable {
        $urls = [];
        $urls[] = 'farah:///slothsoft@farah';
        $urls[] = 'farah://slothsoft@farah:port';
        $urls[] = 'farah://slothsoft@';
        
        foreach ($urls as $ref) {
            yield $ref => [
                $ref
            ];
        }
    }
    
    #[Test]
    #[DataProvider('incompleteUrlProvider')]
    public function testIncompleteUrlParsing(string $ref): void {
        $this->expectException(IncompleteUrlException::class);
        FarahUrl::createFromReference($ref);
    }
    
    /**
     * @return iterable<array{0: string}>
     */
    public static function incompleteUrlProvider(): iterable {
        $urls = [];
        $urls[] = '//slothsoft@farah';
        $urls[] = 'farah://slothsoft';
        $urls[] = 'farah://@farah';
        
        foreach ($urls as $ref) {
            yield $ref => [
                $ref
            ];
        }
    }
    
    #[Test]
    #[DataProvider('notFarahUrlProvider')]
    public function testNotFarahUrlParsing(string $ref): void {
        $this->expectException(ProtocolNotSupportedException::class);
        FarahUrl::createFromReference($ref);
    }
    
    /**
     * @return iterable<array{0: string}>
     */
    public static function notFarahUrlProvider(): iterable {
        $urls = [];
        $urls[] = 'http://slothsoft@farah';
        $urls[] = 'file://slothsoft@farah';
        
        foreach ($urls as $ref) {
            yield $ref => [
                $ref
            ];
        }
    }
    
    #[Test]
    #[DataProvider('absoluteUrlProvider')]
    public function testAbsoluteUrlParsing(string $expected, string $ref): void {
        $url = FarahUrl::createFromReference($ref);
        
        $this->assertSame(FarahUrl::createFromReference($expected), $url);
    }
    
    /**
     * @return iterable<array{0: string, 1: string}>
     */
    public static function absoluteUrlProvider(): iterable {
        $urls = [];
        $urls['farah://slothsoft@farah'] = 'farah://slothsoft@farah/';
        $urls['farah://slothsoft@farah/'] = 'farah://slothsoft@farah/';
        $urls['farah://slothsoft@farah/tmp/..'] = 'farah://slothsoft@farah/';
        $urls['farah://slothsoft@farah/.'] = 'farah://slothsoft@farah/';
        $urls['farah://slothsoft@farah/./'] = 'farah://slothsoft@farah/';
        $urls['farah://slothsoft@farah/./#'] = 'farah://slothsoft@farah/';
        $urls['farah://slothsoft@farah/./#xml'] = 'farah://slothsoft@farah/#xml';
        
        $urls['farah://slothsoft@farah/asset'] = 'farah://slothsoft@farah/asset';
        $urls['farah://slothsoft@farah/asset/'] = 'farah://slothsoft@farah/asset';
        $urls['farah://slothsoft@farah/asset/tmp/..'] = 'farah://slothsoft@farah/asset';
        $urls['farah://slothsoft@farah/asset/tmp/../'] = 'farah://slothsoft@farah/asset';
        
        foreach ($urls as $ref => $expected) {
            yield $ref => [
                $expected,
                $ref
            ];
        }
    }
    
    #[Test]
    #[DataProvider('relativeUrlProvider')]
    public function testRelativeUrlParsing(string $expected, string $ref): void {
        $authority = FarahUrlAuthority::createFromVendorAndModule('slothsoft', 'farah');
        $path = FarahUrlPath::createFromString('/testing');
        $url = FarahUrl::createFromComponents($authority, $path);
        $url = FarahUrl::createFromReference($ref, $url);
        
        $this->assertSame(FarahUrl::createFromReference($expected), $url);
    }
    
    /**
     * @return iterable<array{0: string, 1: string}>
     */
    public static function relativeUrlProvider(): iterable {
        $urls = [];
        $urls['farah://slothsoft@farah/assets'] = 'farah://slothsoft@farah/assets';
        $urls['//slothsoft@farah/assets'] = 'farah://slothsoft@farah/assets';
        $urls['//farah/assets'] = 'farah://slothsoft@farah/assets';
        $urls['/assets'] = 'farah://slothsoft@farah/assets';
        
        $urls['farah://slothsoft@farah'] = 'farah://slothsoft@farah/';
        $urls['//slothsoft@farah'] = 'farah://slothsoft@farah/';
        $urls['//farah'] = 'farah://slothsoft@farah/';
        $urls['//farah#'] = 'farah://slothsoft@farah/';
        $urls['//farah#xml'] = 'farah://slothsoft@farah/#xml';
        
        $urls['/'] = 'farah://slothsoft@farah/';
        $urls['..'] = 'farah://slothsoft@farah/';
        $urls['./..'] = 'farah://slothsoft@farah/';
        
        $urls[''] = 'farah://slothsoft@farah/testing';
        $urls['.'] = 'farah://slothsoft@farah/testing';
        $urls['./'] = 'farah://slothsoft@farah/testing';
        $urls['./.'] = 'farah://slothsoft@farah/testing';
        
        $urls['assets'] = 'farah://slothsoft@farah/testing/assets';
        $urls['./../testing/assets'] = 'farah://slothsoft@farah/testing/assets';
        $urls['/testing/assets'] = 'farah://slothsoft@farah/testing/assets';
        $urls['./assets/tmp/..'] = 'farah://slothsoft@farah/testing/assets';
        
        foreach ($urls as $ref => $expected) {
            yield "'$ref'" => [
                $expected,
                $ref
            ];
        }
    }
    
    /**
     * @throws \Exception
     */
    #[Test]
    public function testFileModifiedTime(): void {
        TestUtils::changeWorkingDirectoryToComposerRoot();
        $assetsPath = realpath('assets/xsl/module.xsl');
        $this->assertIsString($assetsPath);
        
        $assetsUrl = 'farah://slothsoft@farah/xsl/module';
        $dateFormat = 'd.m.y H:i';
        
        $expected = FileSystem::changetime($assetsPath);
        $actual = FileSystem::changetime($assetsUrl);
        
        $this->assertEquals(date($dateFormat, $expected), date($dateFormat, $actual));
    }
    
    #[Test]
    #[DataProvider('componentProvider')]
    public function testCreateFromComponents(string $expectedUrl, FarahUrlAuthority|string $authority, FarahUrlPath|string|null $path, FarahUrlArguments|string|null $args, FarahUrlStreamIdentifier|string|null $fragment): void {
        $expectedUrl = FarahUrl::createFromReference($expectedUrl);
        $actualUrl = FarahUrl::createFromComponents($authority, $path, $args, $fragment);
        
        $this->assertSame($expectedUrl, $actualUrl);
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testHashIsTheCanonicalUrlString(): void {
        $url = FarahUrl::createFromComponents('slothsoft@farah', '/asset', 'b=1&a=2', 'xml');
        
        $this->assertSame('farah://slothsoft@farah/asset?a=2&b=1#xml', $url->hash());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testUrlAndComponentsAreCollectionKeysByValue(): void {
        $url = FarahUrl::createFromComponents('slothsoft@farah', '/asset', 'b=1&a=2', 'xml');
        $keys = [$url, $url->getAssetAuthority(), $url->getAssetPath(), $url->getQueryArguments(), $url->getStreamIdentifier()];
        $map = new Map();
        $set = new Set($keys);
        foreach ($keys as $key) {
            $map->put($key, $key);
            // Bypass URL interning so object identity cannot satisfy the lookup.
            $copy = clone $key;
            $this->assertSame($key, $map->get($copy));
            $set->add($copy);
        }
        $this->assertCount(count($keys), $set);
    }
    
    /**
     * @return iterable<array{string, FarahUrlAuthority|string, FarahUrlPath|string|null, FarahUrlArguments|string|null, FarahUrlStreamIdentifier|string|null}>
     */
    public static function componentProvider(): iterable {
        yield 'all strings' => [
            'farah://slothsoft@farah/some/path?hello=world#xml',
            'slothsoft@farah',
            'some/path',
            'hello=world',
            'xml'
        ];
        yield 'authority object' => [
            'farah://slothsoft@farah/some/path?hello=world#xml',
            FarahUrlAuthority::createFromVendorAndModule('slothsoft', 'farah'),
            'some/path',
            'hello=world',
            'xml'
        ];
        yield 'path object' => [
            'farah://slothsoft@farah/some/path?hello=world#xml',
            'slothsoft@farah',
            FarahUrlPath::createFromString('some/path'),
            'hello=world',
            'xml'
        ];
        yield 'args object' => [
            'farah://slothsoft@farah/some/path?hello=world#xml',
            'slothsoft@farah',
            'some/path',
            FarahUrlArguments::createFromValueList([
                'hello' => 'world'
            ]),
            'xml'
        ];
        yield 'fragment object' => [
            'farah://slothsoft@farah/some/path?hello=world#xml',
            'slothsoft@farah',
            'some/path',
            'hello=world',
            FarahUrlStreamIdentifier::createFromString('xml')
        ];
        yield 'null path' => [
            'farah://slothsoft@farah',
            'slothsoft@farah',
            null,
            null,
            null
        ];
        yield 'empty path' => [
            'farah://slothsoft@farah',
            'slothsoft@farah',
            '',
            null,
            null
        ];
        yield 'slash path' => [
            'farah://slothsoft@farah',
            'slothsoft@farah',
            '/',
            null,
            null
        ];
        yield 'null path /' => [
            'farah://slothsoft@farah/',
            'slothsoft@farah',
            null,
            null,
            null
        ];
        yield 'empty path /' => [
            'farah://slothsoft@farah/',
            'slothsoft@farah',
            '',
            null,
            null
        ];
        yield 'slash path /' => [
            'farah://slothsoft@farah/',
            'slothsoft@farah',
            '/',
            null,
            null
        ];
    }
    
    #[Test]
    #[DataProvider('withAdditionalQueryArgumentsProvider')]
    public function test_withAdditionalQueryArguments(string $url, string $query, string $expected): void {
        $url = FarahUrl::createFromReference($url);
        $args = FarahUrlArguments::createFromQuery($query);
        $expected = FarahUrl::createFromReference($expected);
        
        $this->assertSame($expected, $url->withAdditionalQueryArguments($args));
    }
    
    /**
     * @return iterable<array{0: string, 1: string, 2: string}>
     */
    public static function withAdditionalQueryArgumentsProvider(): iterable {
        yield 'no query stays' => [
            'farah://slothsoft@farah/?a=b',
            '',
            'farah://slothsoft@farah/?a=b'
        ];
        yield 'add query adds' => [
            'farah://slothsoft@farah/?a=b',
            'c=d',
            'farah://slothsoft@farah/?a=b&c=d'
        ];
        yield 'add query sorts' => [
            'farah://slothsoft@farah/?c=d',
            'a=b',
            'farah://slothsoft@farah/?a=b&a=b&c=d'
        ];
        yield 'add query overwrites' => [
            'farah://slothsoft@farah/?a=b',
            'a=1',
            'farah://slothsoft@farah/?a=1'
        ];
        yield 'add query overwrites null' => [
            'farah://slothsoft@farah/?a=b',
            'a=',
            'farah://slothsoft@farah/?a'
        ];
        yield 'add query overwrites array' => [
            'farah://slothsoft@farah/?a[]=b',
            'a[]=1',
            'farah://slothsoft@farah/?a[]=1'
        ];
    }
    
    #[Test]
    #[DataProvider('withAdditionalQueryArguments_overwriteExistingProvider')]
    public function test_withAdditionalQueryArguments_overwriteExisting(string $url, string $query, string $expected, bool $overwriteExisting): void {
        $url = FarahUrl::createFromReference($url);
        $args = FarahUrlArguments::createFromQuery($query);
        $expected = FarahUrl::createFromReference($expected);
        
        $this->assertSame($expected, $url->withAdditionalQueryArguments($args, $overwriteExisting));
    }
    
    /**
     * @return iterable<array{0: string, 1: string, 2: string, 3: bool}>
     */
    public static function withAdditionalQueryArguments_overwriteExistingProvider(): iterable {
        yield 'add query overwrites' => [
            'farah://slothsoft@farah/?a=b',
            'a=1',
            'farah://slothsoft@farah/?a=1',
            true
        ];
        yield 'add query overwrites null' => [
            'farah://slothsoft@farah/?a=b',
            'a=',
            'farah://slothsoft@farah/?a',
            true
        ];
        yield 'add query overwrites array' => [
            'farah://slothsoft@farah/?a[]=b',
            'a[]=1',
            'farah://slothsoft@farah/?a[]=1',
            true
        ];
        
        yield 'add query does not overwrite' => [
            'farah://slothsoft@farah/?a=b',
            'a=1',
            'farah://slothsoft@farah/?a=b',
            false
        ];
        yield 'add query does not overwrite null' => [
            'farah://slothsoft@farah/?a=b',
            'a=',
            'farah://slothsoft@farah/?a=b',
            false
        ];
        yield 'add query does not overwrite array' => [
            'farah://slothsoft@farah/?a[]=b',
            'a[]=1',
            'farah://slothsoft@farah/?a[]=b',
            false
        ];
    }
    
    #[Test]
    #[DataProvider('fragmentProvider')]
    public function test_getFragment(string $url, string $expected): void {
        $url = FarahUrl::createFromReference($url);
        $actual = $url->getFragment();
        
        $this->assertThat($actual, new IsEqual($expected));
    }
    
    /**
     * @return iterable<array{0: string, 1: string}>
     */
    public static function fragmentProvider(): iterable {
        yield 'no fragment is empty string' => [
            'farah://slothsoft@farah/?a=b',
            ''
        ];
        
        yield 'empty fragment is empty string' => [
            'farah://slothsoft@farah/?a=b#',
            ''
        ];
        
        yield 'fragment is something' => [
            'farah://slothsoft@farah/?a=b#xml',
            'xml'
        ];
    }
}
