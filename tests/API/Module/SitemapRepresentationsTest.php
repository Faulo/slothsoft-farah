<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\API\Module;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Internal\SitemapBuilder;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\ProxyResultBuilder;
use Slothsoft\Farah\Module\Module;

/**
 * SitemapRepresentationsTest
 *
 * @see SitemapBuilder
 * @see ProxyResultBuilder
 * @see Module
 *
 * @internal
 */
final class SitemapRepresentationsTest extends TestCase {
    private const XML_REFERENCES = [
        '/sites',
        '/sites#xml',
        '/current-sitemap',
        '/current-sitemap#unknown',
        '/current-sitemap/json#xml'
    ];
    
    private const JSON_REFERENCES = [
        '/sites#json',
        '/current-sitemap#json',
        '/current-sitemap/json',
        '/current-sitemap/json#json'
    ];
    
    /** @return iterable<string, array{string, string, string}> */
    public static function references(): iterable {
        foreach (self::XML_REFERENCES as $reference) {
            yield $reference => [$reference, '/current-sitemap', 'application/xml'];
        }
        foreach (self::JSON_REFERENCES as $reference) {
            yield $reference => [$reference, '/current-sitemap#json', 'application/json'];
        }
    }
    
    #[Test]
    #[DataProvider('references')]
    public function testReferenceSelectsCanonicalRepresentation(string $reference, string $canonical, string $mime): void {
        $result = Module::resolveToResult(FarahUrl::createFromReference('farah://slothsoft@farah' . $reference));
        
        $this->assertSame($mime, $result->lookupMimeType());
        $expected = Module::resolveToExecutable(FarahUrl::createFromReference('farah://slothsoft@farah/current-sitemap'))->createUrl();
        $expected = $expected->withFragment(str_contains($canonical, '#json') ? 'json' : '');
        $this->assertSame('farah://slothsoft@farah' . $canonical, (string) $result->createRealUrl()->withQuery(''));
        $this->assertSame($expected, $result->createRealUrl());
    }
    
    /** @return iterable<string, array{string}> */
    public static function xmlReferences(): iterable {
        foreach (self::XML_REFERENCES as $reference) {
            yield $reference => [$reference];
        }
    }
    
    #[Test]
    #[DataProvider('xmlReferences')]
    public function testDocumentUriUsesTheTargetAssetLocation(string $reference): void {
        $document = Module::resolveToDOMWriter(FarahUrl::createFromReference('farah://slothsoft@farah' . $reference))->toDocument();
        
        $this->assertNotNull($document->documentElement, $reference . ' must expose a populated DOM document.');
        $canonical = Module::resolveToExecutable(FarahUrl::createFromReference('farah://slothsoft@farah/current-sitemap'))->createRealUrl()->withFragment('');
        $this->assertSame((string) $canonical, $document->documentURI, $reference);
    }
    
    /** @return iterable<string, array{list<string>}> */
    public static function equivalentReferences(): iterable {
        yield 'XML, forward' => [self::XML_REFERENCES];
        yield 'XML, reverse' => [array_reverse(self::XML_REFERENCES)];
    }
    
    /** @param list<string> $references */
    #[Test]
    #[DataProvider('equivalentReferences')]
    public function testEquivalentReferencesShareTheSameDocument(array $references): void {
        $expected = null;
        foreach ($references as $reference) {
            $document = Module::resolveToDOMWriter(FarahUrl::createFromReference('farah://slothsoft@farah' . $reference))->toDocument();
            $this->assertNotNull($document->documentElement, $reference . ' must expose a populated DOM document.');
            if ($expected === null) {
                $expected = $document;
            } else {
                $this->assertSame($expected, $document, $reference);
            }
        }
    }
    
    /** @return iterable<string, array{string}> */
    public static function jsonAliases(): iterable {
        foreach (self::JSON_REFERENCES as $reference) {
            if ($reference !== '/current-sitemap#json') {
                yield $reference => [$reference];
            }
        }
    }
    
    #[Test]
    #[DataProvider('jsonAliases')]
    public function testJsonAliasesShareWritersWithTheTarget(string $reference): void {
        $expected = Module::resolveToResult(FarahUrl::createFromReference('farah://slothsoft@farah/current-sitemap#json'));
        $actual = Module::resolveToResult(FarahUrl::createFromReference('farah://slothsoft@farah' . $reference));
        
        $this->assertNotSame($expected, $actual, $reference);
        $this->assertSame($expected->lookupStringWriter(), $actual->lookupStringWriter(), $reference);
        $this->assertSame($expected->lookupStreamWriter(), $actual->lookupStreamWriter(), $reference);
        $this->assertSame($expected->lookupChunkWriter(), $actual->lookupChunkWriter(), $reference);
        $this->assertSame($expected->lookupFileWriter(), $actual->lookupFileWriter(), $reference);
    }
    
    #[Test]
    public function testRepresentationsHaveDistinctResults(): void {
        $xml = Module::resolveToResult(FarahUrl::createFromReference('farah://slothsoft@farah/current-sitemap'));
        $json = Module::resolveToResult(FarahUrl::createFromReference('farah://slothsoft@farah/current-sitemap#json'));
        
        $this->assertNotSame($xml, $json);
    }
}
