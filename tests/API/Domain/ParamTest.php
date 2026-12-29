<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\API\Domain;

use DOMDocument;
use DOMElement;
use DOMXPath;
use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Http\MessageFactory;
use Slothsoft\Farah\Kernel;
use Slothsoft\Farah\Module\Manifest\Manifest;
use Slothsoft\Farah\Module\Module;
use Slothsoft\Farah\RequestStrategy\LookupPageStrategy;
use Slothsoft\FarahTesting\Constraints\DOMNodeEqualTo;
use Slothsoft\FarahTesting\TestUtils;

/**
 * ParamTest
 *
 * @see Kernel
 * @see LookupPageStrategy
 * @see Module
 *
 * @internal
 */
final class ParamTest extends TestCase {
    
    public static function setUpBeforeClass(): void {
        TestUtils::changeWorkingDirectoryToComposerRoot();
        Module::registerWithXmlManifestAndDefaultAssets('slothsoft@test.slothsoft.net', 'test-files/test-domain');
        Kernel::setCurrentSitemap('farah://slothsoft@test.slothsoft.net/sitemap');
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testImplicitDomainFollowsTheCurrentRequestScheme(): void {
        $lookup = new LookupPageStrategy();
        $lookup->createUrl(new ServerRequest('GET', 'http://localhost/page'));
        $lookup->createUrl(new ServerRequest('GET', 'https://localhost/page-with-param'));
        $document = Module::resolveToDOMWriter(FarahUrl::createFromReference('farah://slothsoft@farah/current-sitemap'))->toDocument();
        $this->assertSame('/page-with-param', (new DOMXPath($document))->evaluate('string(//*[@current]/@uri)'));
    }
    
    private static function requestPage(string $path, string $scheme = 'http'): string {
        $_SERVER['REQUEST_URI'] = $path;
        $_SERVER['HTTPS'] = $scheme === 'https'
            ? 'on'
            : 'off';
        
        if ($query = parse_url($path, PHP_URL_QUERY)) {
            $args = [];
            parse_str($query, $args);
            foreach ($args as $key => $value) {
                $_GET[$key] = $value;
            }
        }
        
        $request = MessageFactory::createServerRequest();
        
        Kernel::setCurrentRequest($request);
        
        $lookup = new LookupPageStrategy();
        return (string) $lookup->process($request)->getBody();
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function test_currentRequestPreservesHttpsScheme(): void {
        $document = new DOMDocument();
        $document->loadXML(self::requestPage('/request', 'https'));
        
        $this->assertInstanceOf(DOMElement::class, $document->documentElement);
        $this->assertSame('https://localhost/request', $document->documentElement->getAttribute('href'));
    }
    
    #[Test]
    #[DataProvider('webSchemeProvider')]
    #[RunInSeparateProcess]
    public function test_lookupPageUsesRequestSchemeForGeneratedUrls(string $scheme): void {
        $lookup = new LookupPageStrategy();
        $request = new ServerRequest('GET', "$scheme://localhost/");
        Kernel::setCurrentRequest($request);
        $response = $lookup->process($request);
        $document = new DOMDocument();
        $document->loadXML((string) $response->getBody());
        $xpath = DOMHelper::loadXPath($document, DOMHelper::XPATH_SLOTHSOFT);
        
        $urlNodes = $xpath->query('//*[@url]');
        $this->assertNotFalse($urlNodes);
        foreach ($urlNodes as $node) {
            $this->assertInstanceOf(DOMElement::class, $node);
            $this->assertStringStartsWith("$scheme://", $node->getAttribute('url'));
        }
    }
    
    /**
     * @return iterable<array{0: string}>
     */
    public static function webSchemeProvider(): iterable {
        yield 'HTTP' => [
            'http'
        ];
        yield 'HTTPS' => [
            'https'
        ];
    }
    
    #[Test]
    #[DataProvider('webSchemeProvider')]
    #[RunInSeparateProcess]
    public function test_sitemapUsesRequestSchemeForFullyQualifiedUrls(string $scheme): void {
        $url = FarahUrl::createFromReference('farah://slothsoft@farah/sitemap-generator');
        Kernel::setCurrentRequest(new ServerRequest('GET', "$scheme://localhost/sitemap/"));
        $document = Module::resolveToDOMWriter($url)->toDocument();
        $xpath = new DOMXPath($document);
        $locations = $xpath->query('//*[local-name() = "loc"]');
        $this->assertNotFalse($locations);
        
        $this->assertGreaterThan(0, $locations->length);
        foreach ($locations as $location) {
            $this->assertInstanceOf(\DOMNode::class, $location);
            $this->assertStringStartsWith("$scheme://", $location->textContent);
        }
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function test_currentSitemapTracksResolvedPageAcrossExecutableVariants(): void {
        $lookup = new LookupPageStrategy();
        
        foreach ([
                     '/page' => 'page',
                     '/page-with-param' => 'page-with-param',
                 ] as $path => $expectedName) {
            $response = $lookup->process(new ServerRequest('GET', "http://localhost$path"));
            $document = new DOMDocument();
            $document->loadXML((string) $response->getBody());
            $xpath = DOMHelper::loadXPath($document, DOMHelper::XPATH_SLOTHSOFT);
            $currentNodes = $xpath->query('//*[@current]');
            $this->assertNotFalse($currentNodes);
            
            $this->assertCount(1, $currentNodes);
            $currentNode = $currentNodes->item(0);
            $this->assertInstanceOf(DOMElement::class, $currentNode);
            $this->assertSame($expectedName, $currentNode->getAttribute('name'));
            $this->assertSame($path, $currentNode->getAttribute('uri'));
        }
    }
    
    #[Test]
    #[DataProvider('pageProvider')]
    #[RunInSeparateProcess]
    public function test_lookupTestPage(string $path, string $content): void {
        $dom = new DOMHelper();
        $expected = $dom->parse($content);
        
        $actual = new DOMDocument();
        $actual->loadXML(self::requestPage($path));
        foreach ($actual->getElementsByTagNameNS(DOMHelper::NS_FARAH_MODULE, Manifest::TAG_REQUEST_INFO) as $node) {
            $actual = $node;
            break;
        }
        
        $this->assertThat($actual, new DOMNodeEqualTo($expected));
    }
    
    /**
     * @return iterable<array{0: string, 1: string}>
     */
    public static function pageProvider(): iterable {
        yield '/' => [
            '/',
            <<<EOT
<domain xmlns="http://schema.slothsoft.net/farah/sitemap" xmlns:sfm="http://schema.slothsoft.net/farah/module" name="test.slothsoft.net" vendor="slothsoft" module="farah" ref="/current-sitemap" status-active="" status-public="" version="1.1" title="test.slothsoft.net" uri="/" url="http://test.slothsoft.net/" current="1">
    <file name="request" ref="/current-request" status-active="" status-public="" title="request" uri="/request" url="http://test.slothsoft.net/request">
    </file>
    <file name="request-with-param" ref="/current-request" status-active="" status-public="" title="request-with-param" uri="/request-with-param" url="http://test.slothsoft.net/request-with-param">
        <sfm:param name="param" value="value"/>
    </file>
    <file name="request-with-query" ref="/current-request?param=value" status-active="" status-public="" title="request-with-query" uri="/request-with-query" url="http://test.slothsoft.net/request-with-query">
        <sfm:param name="param" value="should not see this"/>
    </file>
    
    <file name="page" ref="//slothsoft@test.slothsoft.net/page" status-active="" status-public="" title="page" uri="/page" url="http://test.slothsoft.net/page">
        <sfm:param name="param" value="value"/>
    </file>
    <file name="page-with-param" ref="//slothsoft@test.slothsoft.net/page-with-query" status-active="" status-public="" title="page-with-param" uri="/page-with-param" url="http://test.slothsoft.net/page-with-param">
        <sfm:param name="param" value="override"/>
    </file>
    <file name="page-with-query" ref="//slothsoft@test.slothsoft.net/page-with-query" status-active="" status-public="" title="page-with-query" uri="/page-with-query" url="http://test.slothsoft.net/page-with-query">
    </file>
</domain>
EOT
        ];
        
        yield '/request' => [
            '/request',
            <<<EOT
<request-info xmlns="http://schema.slothsoft.net/farah/module" href="http://localhost/request" url="farah://slothsoft@farah/current-request" version="1.1"/>
EOT
        ];
        
        yield '/request?param=value' => [
            '/request?param=value',
            <<<EOT
<request-info xmlns="http://schema.slothsoft.net/farah/module" href="http://localhost/request?param=value" url="farah://slothsoft@farah/current-request?param=value" version="1.1">
    <param name="param" value="value"/>
</request-info>
EOT
        ];
        
        yield '/request-with-param' => [
            '/request-with-param',
            <<<EOT
<request-info xmlns="http://schema.slothsoft.net/farah/module" href="http://localhost/request-with-param" url="farah://slothsoft@farah/current-request?param=value" version="1.1">
    <param name="param" value="value"/>
</request-info>
EOT
        ];
        
        yield '/request-with-param?param=override' => [
            '/request-with-param?param=override',
            <<<EOT
<request-info xmlns="http://schema.slothsoft.net/farah/module" href="http://localhost/request-with-param?param=override" url="farah://slothsoft@farah/current-request?param=override" version="1.1">
    <param name="param" value="override"/>
</request-info>
EOT
        ];
        
        yield '/request-with-query' => [
            '/request-with-query',
            <<<EOT
<request-info xmlns="http://schema.slothsoft.net/farah/module" href="http://localhost/request-with-query" url="farah://slothsoft@farah/current-request?param=value" version="1.1">
    <param name="param" value="value"/>
</request-info>
EOT
        ];
        
        yield '/request-with-query?param=override' => [
            '/request-with-query?param=override',
            <<<EOT
<request-info xmlns="http://schema.slothsoft.net/farah/module" href="http://localhost/request-with-query?param=override" url="farah://slothsoft@farah/current-request?param=value" version="1.1">
    <param name="param" value="value"/>
</request-info>
EOT
        ];
        
        yield '/page' => [
            '/page',
            <<<EOT
<request-info xmlns="http://schema.slothsoft.net/farah/module" href="http://localhost/page" url="farah://slothsoft@test.slothsoft.net/page?param=value" version="1.1">
    <param name="param" value="value"/>
</request-info>
EOT
        ];
        
        yield '/page-with-param' => [
            '/page-with-param',
            <<<EOT
<request-info xmlns="http://schema.slothsoft.net/farah/module" href="http://localhost/page-with-param" url="farah://slothsoft@test.slothsoft.net/page-with-query?param=override" version="1.1">
    <param name="param" value="value"/>
</request-info>
EOT
        ];
        
        yield '/page-with-query' => [
            '/page-with-query',
            <<<EOT
<request-info xmlns="http://schema.slothsoft.net/farah/module" href="http://localhost/page-with-query" url="farah://slothsoft@test.slothsoft.net/page-with-query" version="1.1">
    <param name="param" value="value"/>
</request-info>
EOT
        ];
        
        yield '/page-with-query?param=override' => [
            '/page-with-query?param=override',
            <<<EOT
<request-info xmlns="http://schema.slothsoft.net/farah/module" href="http://localhost/page-with-query?param=override" url="farah://slothsoft@test.slothsoft.net/page-with-query?param=override" version="1.1">
    <param name="param" value="value"/>
</request-info>
EOT
        ];
    }
}
