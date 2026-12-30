<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\API\Module;

use DOMDocument;
use DOMElement;
use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Kernel;
use Slothsoft\Farah\Module\Module;
use Slothsoft\Farah\RequestStrategy\LookupPageStrategy;
use Slothsoft\Farah\Schema\SchemaLocator;
use Slothsoft\Farah\Sites\Domain;

/**
 * SitemapVersionsTest
 *
 * @see \Slothsoft\Farah\Internal\SitemapNormalizer
 * @see \Slothsoft\Farah\Internal\SitemapBuilder
 *
 * @internal
 */
final class SitemapVersionsTest extends TestCase {
    #[Test]
    #[RunInSeparateProcess]
    public function testGeneratorUsesConfiguredLanguagesForEachPage(): void {
        Module::registerWithXmlManifestAndDefaultAssets('example@site', 'test-files/config/routing');
        Module::registerWithXmlManifestAndDefaultAssets('test@sitemap-versions', 'test-files/sitemap-versions');
        Kernel::setCurrentRequest(new ServerRequest('GET', 'https://example.test/'));
        $url = FarahUrl::createFromReference('farah://slothsoft@farah/sitemap-generator');
        $document = Module::resolveToDOMWriter($url)->toDocument();
        $pages = $document->getElementsByTagNameNS(DOMHelper::NS_SITEMAP, 'url');
        $this->assertGreaterThan(1, $pages->length);
        foreach ($pages as $page) {
            $location = $page->getElementsByTagName('loc')->item(0)?->textContent;
            $this->assertNotEmpty($location);
            $links = [];
            foreach ($page->getElementsByTagNameNS(DOMHelper::NS_HTML, 'link') as $link) {
                $this->assertSame('alternate', $link->getAttribute('rel'));
                $links[$link->getAttribute('hreflang')] = $link->getAttribute('href');
            }
            $this->assertSame(['x-default' => $location, 'fr-fr' => "$location?lang=fr-fr", 'de-de' => "$location?lang=de-de", 'en-us' => "$location?lang=en-us"], $links);
        }
    }
    
    /** @return iterable<string, array{string, string, string}> */
    public static function versions(): iterable {
        yield 'unversioned' => ['', DOMHelper::NS_FARAH_SITES, ''];
        yield 'v1.0' => ['1.0', DOMHelper::NS_FARAH_SITES, '1.0'];
        yield 'v1.1' => ['1.1', DOMHelper::NS_FARAH_SITES, '1.1'];
        yield 'v2.0' => ['2.0', Domain::NS_RUNTIME, '1.0'];
    }
    
    /** @throws \Exception */
    #[Test]
    #[DataProvider('versions')]
    #[RunInSeparateProcess]
    public function testVersionSelectsOutputWithoutChangingSources(string $version, string $namespace, string $outputVersion): void {
        Module::registerWithXmlManifestAndDefaultAssets('test@sitemap-versions', 'test-files/sitemap-versions');
        $sourceUrl = FarahUrl::createFromReference('farah://test@sitemap-versions/' . ($version === '2.0'
                ? 'configuration'
                : 'legacy'));
        $source = Module::resolveToDOMWriter($sourceUrl)->toDocument();
        $sourceRoot = $source->documentElement;
        $this->assertInstanceOf(DOMElement::class, $sourceRoot);
        if ($version === '') {
            $sourceRoot->removeAttribute('version');
        } else {
            $sourceRoot->setAttribute('version', $version);
        }
        $original = $source->saveXML();
        $originalUri = $source->documentURI;
        $included = Module::resolveToDOMWriter(FarahUrl::createFromReference('farah://test@sitemap-versions/included'))->toDocument();
        $originalIncluded = $included->saveXML();
        if ($version === '2.0') {
            $this->assertTrue($source->schemaValidate('farah://slothsoft@farah/schema/sitemap/2.0'));
        }
        Kernel::setCurrentSitemap($sourceUrl);
        Kernel::setCurrentRequest(new ServerRequest('GET', 'https://example.test/'));
        $url = FarahUrl::createFromReference('farah://slothsoft@farah/current-sitemap');
        $result = Module::resolveToResult($url);
        $this->assertSame('application/xml', $result->lookupMimeType());
        $writer = $result->lookupDOMWriter();
        $output = $writer->toDocument();
        $root = $output->documentElement;
        $this->assertInstanceOf(DOMElement::class, $root);
        $this->assertNotSame($source, $output);
        $this->assertSame($output, $writer->toDocument());
        $this->assertSame($output, Module::resolveToDOMWriter($url->withQuery('unused=value'))->toDocument());
        $this->assertSame($namespace, $root->namespaceURI);
        $this->assertSame($outputVersion, $root->getAttribute('version'));
        $this->assertSame((string) $result->createRealUrl(), $output->documentURI);
        $this->assertSame((string) $sourceUrl, $result->createRealUrl()->getQueryArguments()->get('sitemap'));
        $this->assertSame('https', $result->createRealUrl()->getQueryArguments()->get('scheme'));
        $this->assertSame('example.test', $root->getAttribute('title'));
        $this->assertSame('https://example.test/', $root->getAttribute('url'));
        $this->assertCount(0, $output->getElementsByTagNameNS('*', 'include-pages'));
        $this->assertCount(6, $output->getElementsByTagNameNS($namespace, 'page'));
        $this->assertCount(1, $output->getElementsByTagNameNS($namespace, 'file'));
        
        $domain = new Domain($output);
        $strategy = new LookupPageStrategy($domain);
        $target = $strategy->createUrl(new ServerRequest('GET', 'https://example.test/section/child/nested/'));
        $this->assertSame('farah://test@sitemap-versions/payload?lang=en', (string) $target);
        $this->assertSame('/section/child/nested/', $domain->getCurrentPageNode()?->getAttribute('uri'));
        $this->assertSame('https://example.test/section/child/file.xml', $domain->getXPath()->evaluate('string(//*[@name="file.xml"]/@url)'));
        $this->assertSame('', $domain->getXPath()->evaluate('string(//*[@name="external"]/@title)'));
        $this->assertSame('/elsewhere', $domain->getXPath()->evaluate('string(//*[@name="external"]/@ext)'));
        $this->assertCount(1, $output->getElementsByTagNameNS(DOMHelper::NS_FARAH_MODULE, 'param'));
        
        $json = Module::resolveToResult($url->withFragment('json'))->lookupStringWriter()->toString();
        $this->assertContains('/section/child/nested/', json_decode($json, true, 512, JSON_THROW_ON_ERROR));
        $google = Module::resolveToDOMWriter(FarahUrl::createFromReference('farah://slothsoft@farah/sitemap-generator'))->toDocument();
        $this->assertSame(0, $google->getElementsByTagNameNS(DOMHelper::NS_HTML, 'link')->length);
        $googleXml = $google->saveXML();
        $this->assertNotFalse($googleXml);
        $this->assertStringContainsString('https://example.test/section/child/', $googleXml);
        
        if ($version === '2.0') {
            $this->assertSame('domain', $root->nodeName);
            $this->assertCount(0, $output->getElementsByTagNameNS(DOMHelper::NS_FARAH_SITES, '*'));
            $this->assertSame('farah://slothsoft@farah/schema/runtime-sitemap/1.0', (new SchemaLocator())->findSchemaLocation($output));
            $this->assertTrue($output->schemaValidate('farah://slothsoft@farah/schema/runtime-sitemap/1.0'));
            $this->assertFalse($root->hasAttributeNS(DOMHelper::NS_FARAH_DICTIONARY, 'languages'));
            $this->assertFalse($root->hasAttributeNS(DOMHelper::NS_XSI, 'schemaLocation'));
            $this->assertSame(1.0, $domain->getXPath()->evaluate('count(/sfr:domain)'));
        }
        $this->assertSame($original, $source->saveXML());
        $this->assertSame($originalUri, $source->documentURI);
        $this->assertSame($originalIncluded, $included->saveXML());
    }
    
    /** @return iterable<string, array{string, string}> */
    public static function invalidDocuments(): iterable {
        $source = '<domain xmlns="' . DOMHelper::NS_FARAH_SITES . '" version="2.0" %s/>';
        foreach (['uri="/"', 'url="https://example.test/"', 'current="1"'] as $attribute) {
            yield 'configuration forbids ' . $attribute => [sprintf($source, $attribute), 'sitemap/2.0'];
        }
        foreach (['title', 'uri', 'url'] as $missing) {
            $attributes = ['title' => 'example.test', 'uri' => '/', 'url' => 'https://example.test/'];
            unset($attributes[$missing]);
            $xml = '<domain xmlns="' . Domain::NS_RUNTIME . '" version="1.0"';
            foreach ($attributes as $name => $value) {
                $xml .= ' ' . $name . '="' . $value . '"';
            }
            yield 'runtime requires ' . $missing => [$xml . '/>', 'runtime-sitemap/1.0'];
        }
        yield 'runtime forbids includes' => ['<domain xmlns="' . Domain::NS_RUNTIME . '" version="1.0" title="example.test" uri="/" url="https://example.test/"><include-pages ref="/anything"/></domain>', 'runtime-sitemap/1.0'];
        yield 'runtime forbids foreign attributes' => ['<domain xmlns="' . Domain::NS_RUNTIME . '" xmlns:meta="urn:metadata" version="1.0" title="example.test" uri="/" url="https://example.test/" meta:label="foreign"/>', 'runtime-sitemap/1.0'];
        yield 'runtime forbids foreign elements' => ['<domain xmlns="' . Domain::NS_RUNTIME . '" version="1.0" title="example.test" uri="/" url="https://example.test/"><metadata xmlns="urn:metadata"/></domain>', 'runtime-sitemap/1.0'];
    }
    
    #[Test]
    #[DataProvider('invalidDocuments')]
    public function testSchemasEnforceDistinctContracts(string $xml, string $schema): void {
        $document = new DOMDocument();
        $document->loadXML($xml);
        $isUsingInternalErrors = libxml_use_internal_errors(true);
        try {
            $this->assertFalse($document->schemaValidate('farah://slothsoft@farah/schema/' . $schema));
            $this->assertNotEmpty(libxml_get_errors());
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($isUsingInternalErrors);
        }
    }
}
