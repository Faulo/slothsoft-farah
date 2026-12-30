<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\RequestStrategy;

use GuzzleHttp\Psr7\Uri;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\UriInterface;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Http\MessageFactory;
use Slothsoft\Farah\Module\Module;

/**
 * LookupAssetStrategyTest
 *
 * @see LookupAssetStrategy
 *
 * @internal
 */
final class LookupAssetStrategyTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(LookupAssetStrategy::class), "Failed to load class 'Slothsoft\Farah\RequestStrategy\LookupAssetStrategy'!");
    }
    
    #[Test]
    #[DataProvider('assetUrlProvider')]
    public function testLookupUrl(UriInterface $input, FarahUrl $expected): void {
        $request = MessageFactory::createCustomRequest('GET', $input);
        
        $sut = new LookupAssetStrategy();
        $actual = $sut->createUrl($request);
        
        $this->assertEquals($expected, $actual);
    }
    
    #[Test]
    #[DataProvider('relativeAssetUrlProvider')]
    public function testLookupRelativeUrl(string $path): void {
        $request = MessageFactory::createCustomRequest('GET', new Uri($path));
        $expected = FarahUrl::createFromReference($path, Module::getBaseUrl());
        
        $sut = new LookupAssetStrategy();
        $actual = $sut->createUrl($request);
        
        $this->assertEquals($expected, $actual);
    }
    
    /**
     * @return iterable<array{0: string}>
     */
    public static function relativeAssetUrlProvider(): iterable {
        yield 'root path' => [
            '/'
        ];
        
        yield 'path without authority' => [
            '/phpinfo'
        ];
    }
    
    /**
     * @return iterable<array{0: UriInterface, 1: FarahUrl}>
     */
    public static function assetUrlProvider(): iterable {
        yield 'path' => [
            new Uri('/slothsoft@farah/phpinfo'),
            FarahUrl::createFromReference('farah://slothsoft@farah/phpinfo')
        ];
        
        yield 'path with query' => [
            new Uri('/slothsoft@farah/phpinfo?a=b'),
            FarahUrl::createFromReference('farah://slothsoft@farah/phpinfo?a=b')
        ];
        
        yield 'PSR-7 Farah URI with a different authority' => [
            new Uri('farah://example@module/data?a=b#json'),
            FarahUrl::createFromReference('farah://example@module/data?a=b#json')
        ];
        
        yield 'farah url' => [
            FarahUrl::createFromUri(new Uri('farah://slothsoft@farah/phpinfo?a=b')),
            FarahUrl::createFromReference('farah://slothsoft@farah/phpinfo?a=b')
        ];
    }
}
