<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use DOMDocument;
use DOMXPath;
use GuzzleHttp\Psr7\ServerRequest;
use LogicException;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Module;
use Slothsoft\Farah\RequestStrategy\LookupAssetStrategy;

/**
 * ConfigBuilderTest
 *
 * @see ConfigBuilder
 * @internal
 */
final class ConfigBuilderTest extends TestCase {
    #[Test]
    #[RunInSeparateProcess]
    public function testMergedSettingsAreAvailableAsPublicXml(): void {
        Module::registerWithXmlManifestAndDefaultAssets('example@module', 'test-files/config/base');
        Module::registerWithXmlManifestAndDefaultAssets('example@site', 'test-files/config/site');
        $url = FarahUrl::createFromReference('farah://slothsoft@farah/current-config');
        $result = Module::resolveToResult($url);
        $this->assertSame($result, Module::resolveToResult($url->withQuery('ignored=1')));
        $this->assertSame('application/xml', $result->lookupMimeType());
        $this->assertSame((string) $url, $result->lookupDOMWriter()->toDocument()->documentURI);
        
        $request = new ServerRequest('GET', 'https://example.test/slothsoft@farah/current-config');
        $response = (new LookupAssetStrategy())->process($request);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringStartsWith('application/xml', $response->getHeaderLine('Content-Type'));
        $document = new DOMDocument();
        $this->assertTrue($document->loadXML((string) $response->getBody()));
        $xpath = new DOMXPath($document);
        $this->assertSame('config', $document->documentElement?->tagName);
        $this->assertFalse($xpath->evaluate('boolean(//@type | //@key | /config/@name | //list/*/@name)'));
        $module = "/*/*[@name='example']/*[@name='module']";
        $this->assertSame('true', $xpath->evaluate("string($module/boolean[@name='enabled'])"));
        $this->assertSame(1.0, $xpath->evaluate("count(/config/map[@name='example']/map[@name='module']/list[@name='labels']/*)"));
        $this->assertSame('three', $xpath->evaluate("string($module/*[@name='labels']/*)"));
        $this->assertSame('5', $xpath->evaluate("string($module/map[@name='nested']/integer[@name='change'])"));
        $sample = "$module/map[@name='sample']";
        $this->assertSame('<text> & "quotes"', $xpath->evaluate("string($sample/string[@name='a/b & c'])"));
        $this->assertSame('map', $xpath->evaluate("name($sample/*[@name='emptyMap'])"));
        $this->assertSame('list', $xpath->evaluate("name($sample/*[@name='emptyList'])"));
        $this->assertSame('string', $xpath->evaluate("name($sample/*[@name='blank'])"));
        $list = "$sample/list[@name='nestedList']";
        $this->assertSame('0.125', $xpath->evaluate("string($list/*[1]/float[@name='ratio'])"));
        $this->assertSame('false', $xpath->evaluate("string($list/*[2][self::boolean])"));
        $this->assertSame('false', $xpath->evaluate("string($list/*[3][self::string])"));
        $this->assertSame('null', $xpath->evaluate("name($list/*[4])"));
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testConfigDocumentFreezesTheSettingsAndIsADetachedSnapshot(): void {
        $url = FarahUrl::createFromReference('farah://example@module/settings');
        $writer = Module::createConfigDocumentWriter($url);
        $document = $writer->toDocument();
        $this->assertSame((string) $url, $document->documentURI);
        $document->loadXML('<config />');
        $this->assertNotSame($document->saveXML(), $writer->toDocument()->saveXML());
        $parent = new DOMDocument();
        $parent->documentURI = 'file:///parent.xml';
        $element = $writer->toElement($parent);
        $this->assertSame($parent, $element->ownerDocument);
        $this->assertSame('config', $element->tagName);
        $this->assertTrue($element->hasChildNodes());
        $this->assertSame('file:///parent.xml', $parent->documentURI);
        $this->expectException(LogicException::class);
        Module::registerWithXmlManifestAndDefaultAssets('example@late', 'test-files/config/site');
    }
}
