<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use DOMDocument;
use DOMElement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Farah\Exception\EmptySitemapException;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Module;
use Slothsoft\Farah\Sites\Domain;

/**
 * @see LegacySitemapNormalizer
 * @internal
 */
final class LegacySitemapNormalizerTest extends TestCase {
    /** @return iterable<string, array{string}> */
    public static function versions(): iterable {
        yield 'unversioned' => [''];
        yield 'v1.0' => ['1.0'];
        yield 'v1.1' => ['1.1'];
    }
    
    /** @throws \DOMException */
    #[Test]
    #[DataProvider('versions')]
    public function testLegacyDocumentContractIsPreserved(string $version): void {
        $source = new DOMDocument();
        $source->loadXML(<<<'XML'
            <?xml version="1.0" encoding="UTF-8"?>
            <!DOCTYPE sfs:domain [<!ENTITY greeting "Hello &amp; goodbye">]>
            <!-- document comment -->
            <sfs:domain xmlns:sfs="http://schema.slothsoft.net/farah/sitemap" xmlns:meta="urn:metadata"
                xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
                name="example.test" title="Authored title" current="1"
                xsi:schemaLocation="http://schema.slothsoft.net/farah/sitemap legacy.xsd">
                <sfs:page name="section" title="" uri="stale" url="stale"><sfs:file name="file.xml"/></sfs:page>
                <sfs:page name="empty" ext=""/>
                <sfs:page name="external" ext="/special?x=1&amp;y=2" redirect="/elsewhere"/>
                <meta:metadata>&greeting;<![CDATA[<content> & text]]></meta:metadata>
            </sfs:domain>
            <?after document?>
            XML
        );
        $sourceRoot = $source->documentElement;
        $this->assertInstanceOf(DOMElement::class, $sourceRoot);
        if ($version !== '') {
            $sourceRoot->setAttribute('version', $version);
        }
        $source->documentURI = 'farah://test@legacy/source';
        $source->formatOutput = true;
        $original = $source->saveXML();
        $output = (new LegacySitemapNormalizer())->normalize($source, 'http');
        $root = $output->documentElement;
        $this->assertInstanceOf(DOMElement::class, $root);
        $this->assertNotSame($source, $output);
        $this->assertNotSame($sourceRoot, $root);
        $this->assertSame(DOMHelper::NS_FARAH_SITES, $root->namespaceURI);
        $this->assertSame('sfs', $root->prefix);
        $this->assertSame($version, $root->getAttribute('version'));
        $this->assertSame($version !== '', $root->hasAttribute('version'));
        $this->assertSame('Authored title', $root->getAttribute('title'));
        $this->assertSame('1', $root->getAttribute('current'));
        $this->assertSame(DOMHelper::NS_FARAH_SITES . ' legacy.xsd', $root->getAttributeNS(DOMHelper::NS_XSI, 'schemaLocation'));
        $xpath = (new Domain($output))->getXPath();
        $this->assertSame('http://example.test/', $root->getAttribute('url'));
        $this->assertSame('', $xpath->evaluate('string(//*[@name="section"]/@title)'));
        $this->assertSame('/section/', $xpath->evaluate('string(//*[@name="section"]/@uri)'));
        $this->assertSame('/section/file.xml', $xpath->evaluate('string(//*[@name="file.xml"]/@uri)'));
        $this->assertSame('file.xml', $xpath->evaluate('string(//*[@name="file.xml"]/@title)'));
        $this->assertSame('', $xpath->evaluate('string(//*[@name="empty"]/@uri)'));
        $this->assertSame('http://example.test', $xpath->evaluate('string(//*[@name="empty"]/@url)'));
        $this->assertSame('/special?x=1&y=2', $xpath->evaluate('string(//*[@name="external"]/@uri)'));
        $this->assertSame('/elsewhere', $xpath->evaluate('string(//*[@name="external"]/@redirect)'));
        $this->assertSame($source->doctype?->internalSubset, $output->doctype?->internalSubset);
        $this->assertSame(1.0, $xpath->evaluate('count(/comment())'));
        $this->assertSame(1.0, $xpath->evaluate('count(/processing-instruction("after"))'));
        $metadata = $output->getElementsByTagNameNS('urn:metadata', 'metadata')->item(0);
        $this->assertInstanceOf(DOMElement::class, $metadata);
        $sourceMetadata = $source->getElementsByTagNameNS('urn:metadata', 'metadata')->item(0);
        $this->assertInstanceOf(DOMElement::class, $sourceMetadata);
        $this->assertSame($source->saveXML($sourceMetadata), $output->saveXML($metadata));
        $this->assertSame(XML_ENTITY_REF_NODE, $metadata->firstChild?->nodeType);
        $this->assertSame($source->documentURI, $output->documentURI);
        $this->assertSame($source->encoding, $output->encoding);
        $this->assertSame($source->formatOutput, $output->formatOutput);
        $this->assertSame($source->preserveWhiteSpace, $output->preserveWhiteSpace);
        $this->assertSame($original, $source->saveXML());
    }
    
    /** @throws \Exception */
    #[Test]
    #[RunInSeparateProcess]
    public function testLegacyIncludesRetainInsertionContextAndLeaveSourcesUnchanged(): void {
        Module::registerWithXmlManifestAndDefaultAssets('test@sitemap-versions', 'test-files/sitemap-versions', false);
        $source = Module::resolveToDOMWriter(FarahUrl::createFromReference('farah://test@sitemap-versions/legacy'))->toDocument();
        $included = Module::resolveToDOMWriter(FarahUrl::createFromReference('farah://test@sitemap-versions/included'))->toDocument();
        $original = $source->saveXML();
        $originalIncluded = $included->saveXML();
        $output = (new LegacySitemapNormalizer())->normalize($source, 'https');
        $domain = new Domain($output);
        $xpath = $domain->getXPath();
        $this->assertCount(0, $output->getElementsByTagNameNS(DOMHelper::NS_FARAH_SITES, 'include-pages'));
        $this->assertSame('1.1', $output->documentElement?->getAttribute('version'));
        $this->assertSame('/section/child/nested/', $xpath->evaluate('string(//*[@name="nested"]/@uri)'));
        $nodes = $xpath->query('//*[@name="nested"]');
        $this->assertNotFalse($nodes);
        $node = $nodes->item(0);
        $this->assertInstanceOf(DOMElement::class, $node);
        $this->assertSame('farah://test@sitemap-versions/payload?lang=en', (string) $domain->lookupAssetUrl($node));
        $this->assertSame($original, $source->saveXML());
        $this->assertSame($originalIncluded, $included->saveXML());
    }
    
    /** @throws \DOMException */
    #[Test]
    public function testEmptySourceIsRejected(): void {
        $this->expectException(EmptySitemapException::class);
        (new LegacySitemapNormalizer())->normalize(new DOMDocument(), 'https');
    }
}
