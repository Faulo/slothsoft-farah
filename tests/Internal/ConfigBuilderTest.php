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
        $module = "/config/entry[@key='example']/entry[@key='module']";
        $this->assertSame('true', $xpath->evaluate("string($module/entry[@key='enabled'][@type='boolean'])"));
        $this->assertSame(1.0, $xpath->evaluate("count(/config/entry[@key='example']/entry[@key='module']/entry[@key='labels']/item)"));
        $this->assertSame('three', $xpath->evaluate("string($module/entry[@key='labels']/item)"));
        $this->assertSame('5', $xpath->evaluate("string($module/entry[@key='nested']/entry[@key='change'][@type='integer'])"));
        $sample = "$module/entry[@key='sample']";
        $this->assertSame('<text> & "quotes"', $xpath->evaluate("string($sample/entry[@key='a/b & c'])"));
        $this->assertSame('map', $xpath->evaluate("string($sample/entry[@key='emptyMap']/@type)"));
        $this->assertSame('list', $xpath->evaluate("string($sample/entry[@key='emptyList']/@type)"));
        $this->assertSame('string', $xpath->evaluate("string($sample/entry[@key='blank']/@type)"));
        $list = "$sample/entry[@key='nestedList']";
        $this->assertSame('0.125', $xpath->evaluate("string($list/item[1]/entry[@key='ratio'][@type='float'])"));
        $this->assertSame('false', $xpath->evaluate("string($list/item[2][@type='boolean'])"));
        $this->assertSame('false', $xpath->evaluate("string($list/item[3][@type='string'])"));
        $this->assertSame('null', $xpath->evaluate("string($list/item[4]/@type)"));
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testConfigDocumentFreezesTheSettingsAndIsADetachedSnapshot(): void {
        $document = Module::createConfigDocument();
        $document->loadXML('<config />');
        $this->assertNotSame($document->saveXML(), Module::createConfigDocument()->saveXML());
        $this->expectException(LogicException::class);
        Module::registerWithXmlManifestAndDefaultAssets('example@late', 'test-files/config/site');
    }
}
