<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use DOMDocument;
use DOMElement;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Farah\Exception\EmptySitemapException;
use Slothsoft\Farah\Sites\Domain;

/**
 * RuntimeSitemapNormalizerTest
 *
 * @see RuntimeSitemapNormalizer
 * @internal
 */
final class RuntimeSitemapNormalizerTest extends TestCase {
    /** @throws \DOMException */
    #[Test]
    public function testRuntimeSerializationEmitsOnlyTheRuntimeVocabulary(): void {
        $source = new DOMDocument();
        $source->load('test-files/sitemap-versions/serialization.xml');
        $source->documentURI = 'farah://test@sitemap-versions/serialization';
        $source->formatOutput = true;
        $original = $source->saveXML();
        $output = (new RuntimeSitemapNormalizer())->normalize($source, 'https');
        $root = $output->documentElement;
        $this->assertInstanceOf(DOMElement::class, $root);
        $this->assertSame(Domain::NS_RUNTIME, $root->namespaceURI);
        $this->assertSame('domain', $root->nodeName);
        $this->assertSame('1.0', $root->getAttribute('version'));
        $this->assertSame('Hello & goodbye', $root->getAttribute('title'));
        $this->assertSame('de', $root->getAttributeNS(DOMHelper::NS_XML, 'lang'));
        $this->assertFalse($root->hasAttributeNS(DOMHelper::NS_XML, 'space'));
        $this->assertFalse($root->hasAttributeNS('urn:metadata', 'label'));
        $this->assertFalse($root->hasAttributeNS('urn:occupied', 'label'));
        $this->assertFalse($root->hasAttributeNS(DOMHelper::NS_XSI, 'schemaLocation'));
        $this->assertFalse($root->hasAttribute('arbitrary'));
        $this->assertSame(DOMHelper::NS_FARAH_MODULE, $root->lookupNamespaceURI('sfm'));
        $xpath = new \DOMXPath($output);
        $this->assertSame(2.0, $xpath->evaluate('count(/*/namespace::*[name() != "xml"])'));
        $this->assertSame(0.0, $xpath->evaluate('count(//text() | //comment() | //processing-instruction())'));
        $pages = $output->getElementsByTagNameNS(Domain::NS_RUNTIME, 'page');
        $this->assertCount(3, $pages);
        $page = $pages->item(0);
        $this->assertInstanceOf(DOMElement::class, $page);
        $specialName = "A&\"<é\r\n\t";
        $this->assertSame($specialName, $page->getAttribute('name'));
        $this->assertSame('', $page->getAttribute('title'));
        $this->assertSame('/' . $specialName . '/', $page->getAttribute('uri'));
        $this->assertSame('https://example.test/' . $specialName . '/', $page->getAttribute('url'));
        $this->assertSame('/asset?a=1&b="quoted"', $page->getAttribute('ref'));
        $this->assertFalse($page->hasAttributeNS(DOMHelper::NS_FARAH_SITES, 'label'));
        $parameters = $output->getElementsByTagNameNS(DOMHelper::NS_FARAH_MODULE, 'param');
        $this->assertCount(1, $parameters);
        $parameter = $parameters->item(0);
        $this->assertInstanceOf(DOMElement::class, $parameter);
        $this->assertSame('sfm:param', $parameter->nodeName);
        $this->assertSame("tab\tline\nreturn\r&\"<", $parameter->getAttribute('value'));
        $this->assertSame('local', $parameter->getAttribute('scope'));
        $this->assertSame('string', $parameter->getAttribute('type'));
        $this->assertFalse($parameter->hasAttribute('arbitrary'));
        $this->assertFalse($parameter->hasAttributeNS('urn:metadata', 'label'));
        $file = $output->getElementsByTagNameNS(Domain::NS_RUNTIME, 'file')->item(0);
        $this->assertInstanceOf(DOMElement::class, $file);
        $this->assertSame('/' . $specialName . '/file.xml', $file->getAttribute('uri'));
        $empty = $pages->item(1);
        $this->assertInstanceOf(DOMElement::class, $empty);
        $this->assertSame('', $empty->getAttribute('uri'));
        $this->assertSame('https://example.test', $empty->getAttribute('url'));
        $external = $pages->item(2);
        $this->assertInstanceOf(DOMElement::class, $external);
        $this->assertSame('/special?x=1&y=2', $external->getAttribute('uri'));
        $this->assertSame('/elsewhere', $external->getAttribute('redirect'));
        $this->assertCount(0, $output->getElementsByTagName('plain'));
        $this->assertCount(0, $output->getElementsByTagNameNS('urn:metadata', '*'));
        $xml = $output->saveXML();
        $this->assertIsString($xml);
        $this->assertSame(1, substr_count($xml, 'xmlns='));
        $this->assertSame(1, substr_count($xml, 'xmlns:sfm='));
        $this->assertSame($source->documentURI, $output->documentURI);
        $this->assertSame($source->formatOutput, $output->formatOutput);
        $this->assertSame($source->preserveWhiteSpace, $output->preserveWhiteSpace);
        $this->assertSame($original, $source->saveXML());
        $this->assertNotSame($source, $output);
    }
    
    /** @throws \DOMException */
    #[Test]
    public function testRuntimeSchemaAllowsXmlLangAndModuleParameters(): void {
        $source = new DOMDocument();
        $source->loadXML('<domain xmlns="' . DOMHelper::NS_FARAH_SITES . '" xmlns:p="' . DOMHelper::NS_FARAH_MODULE . '" version="2.0" name="example.test" xml:lang="en"><page name="child" xml:lang="de"><p:param name="language" value="de" scope="local" type="string"/></page></domain>');
        $output = (new RuntimeSitemapNormalizer())->normalize($source, 'https');
        $this->assertTrue($output->schemaValidate('farah://slothsoft@farah/schema/runtime-sitemap/1.0'));
        $page = $output->getElementsByTagNameNS(Domain::NS_RUNTIME, 'page')->item(0);
        $this->assertInstanceOf(DOMElement::class, $page);
        $this->assertSame('de', $page->getAttributeNS(DOMHelper::NS_XML, 'lang'));
    }
    
    /** @throws \DOMException */
    #[Test]
    public function testRuntimeSerializationPreservesSourceEncoding(): void {
        $source = new DOMDocument();
        $source->loadXML('<?xml version="1.0" encoding="ISO-8859-1"?><domain xmlns="' . DOMHelper::NS_FARAH_SITES . '" version="2.0" name="example.test"><page name="caf&#233;"/></domain>');
        $output = (new RuntimeSitemapNormalizer())->normalize($source, 'https');
        $page = $output->getElementsByTagNameNS(Domain::NS_RUNTIME, 'page')->item(0);
        $this->assertInstanceOf(DOMElement::class, $page);
        $this->assertSame('café', $page->getAttribute('name'));
        $this->assertSame('/café/', $page->getAttribute('uri'));
        $this->assertSame($source->encoding, $output->encoding);
        $xml = $output->saveXML();
        $this->assertIsString($xml);
        $roundtrip = new DOMDocument();
        $this->assertTrue($roundtrip->loadXML($xml));
        $roundtripPage = $roundtrip->getElementsByTagNameNS(Domain::NS_RUNTIME, 'page')->item(0);
        $this->assertInstanceOf(DOMElement::class, $roundtripPage);
        $this->assertSame('café', $roundtripPage->getAttribute('name'));
        $this->assertSame('/café/', $roundtripPage->getAttribute('uri'));
    }
    
    /** @throws \DOMException */
    #[Test]
    public function testEmptySourceIsRejected(): void {
        $this->expectException(EmptySitemapException::class);
        (new RuntimeSitemapNormalizer())->normalize(new DOMDocument(), 'https');
    }
}


