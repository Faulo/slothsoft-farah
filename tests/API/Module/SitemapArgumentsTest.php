<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\API\Module;

use DOMElement;
use Exception;
use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\Kernel;
use Slothsoft\Farah\Module\Module;
use Slothsoft\Farah\Sites\Domain;

/** @internal */
final class SitemapArgumentsTest extends TestCase {
    #[Test]
    #[RunInSeparateProcess]
    public function testSiteSitemapIsRestoredAfterRuntimeOverride(): void {
        Module::registerWithXmlManifestAndDefaultAssets('example@site', 'test-files/config/routing');
        Module::registerWithXmlManifestAndDefaultAssets('test@sitemap-versions', 'test-files/sitemap-versions');
        $configured = FarahUrl::createFromReference('farah://test@sitemap-versions/configuration?lang=de#xml');
        $this->assertSame($configured, Kernel::getCurrentSitemap());
        $this->assertSame($configured->getAssetAuthority(), Module::getBaseUrl()->getAssetAuthority());
        $current = FarahUrl::createFromReference(Domain::CURRENT_SITEMAP);
        $original = Module::resolveToExecutable($current);
        $this->assertSame((string) $configured, $original->getUrlArguments()->get('sitemap'));
        Kernel::setCurrentSitemap('farah://test@sitemap-versions/legacy');
        $this->assertNotSame($original, Module::resolveToExecutable($current));
        $this->assertSame($original, Module::resolveToExecutable($current->withQueryArguments(FarahUrlArguments::createFromValueList(['sitemap' => $configured]))));
        Kernel::clearCurrentSitemap();
        $this->assertSame($original, Module::resolveToExecutable($current));
    }
    
    /** @throws Exception */
    #[Test]
    #[RunInSeparateProcess]
    public function testCanonicalInputsControlExecutableIdentityAndDeferredNormalization(): void {
        Module::registerWithXmlManifestAndDefaultAssets('test@sitemap-versions', 'test-files/sitemap-versions');
        $legacy = FarahUrl::createFromReference('farah://test@sitemap-versions/legacy');
        $configuration = $legacy->withPath('/configuration');
        Kernel::setCurrentSitemap($legacy);
        Kernel::setCurrentRequest(new ServerRequest('GET', 'http://example.test/'));
        $url = FarahUrl::createFromReference(Domain::CURRENT_SITEMAP);
        $first = Module::resolveToExecutable($url);
        foreach (['/sites', '/current-sitemap/json', '/sitemap-generator/sites'] as $path) {
            Module::resolveToResult($url->withPath($path));
        }
        $explicit = $url->withQueryArguments(FarahUrlArguments::createFromValueList(['sitemap' => $legacy, 'scheme' => 'HTTP', 'unused' => 'value']));
        $this->assertSame($first, Module::resolveToExecutable($explicit));
        $this->assertSame(['scheme' => 'http', 'sitemap' => (string) $legacy], $first->createUrl()->getQueryArguments()->getValueList());
        
        $httpsUrl = $first->createUrl()->withQueryArguments($first->createUrl()->getQueryArguments()->withArgument('scheme', 'https'));
        $https = Module::resolveToExecutable($httpsUrl);
        $this->assertNotSame($first, $https);
        $this->assertSame('https://example.test/', $https->lookupDefaultResult()->lookupDOMWriter()->toDocument()->documentElement?->getAttribute('url'));
        $otherSourceUrl = $first->createUrl()->withQueryArguments($first->createUrl()->getQueryArguments()->withArgument('sitemap', $configuration));
        $otherSource = Module::resolveToExecutable($otherSourceUrl);
        $this->assertNotSame($first, $otherSource);
        $otherDocument = $otherSource->lookupDefaultResult()->lookupDOMWriter()->toDocument();
        $this->assertSame(Domain::NS_RUNTIME, $otherDocument->documentElement?->namespaceURI);
        $this->assertSame('http', $otherSource->createUrl()->getQueryArguments()->get('scheme'));
        
        // Change globals before materializing the first document: its inputs
        // were already captured during sanitation, not deferred to the writer.
        Kernel::setCurrentSitemap($configuration);
        Kernel::setCurrentRequest(new ServerRequest('GET', 'https://example.test/'));
        $firstDocument = $first->lookupDefaultResult()->lookupDOMWriter()->toDocument();
        $firstRoot = $firstDocument->documentElement;
        $this->assertInstanceOf(DOMElement::class, $firstRoot);
        $this->assertSame('http://example.test/', $firstRoot->getAttribute('url'));
        $this->assertSame('1.1', $firstRoot->getAttribute('version'));
        $this->assertSame((string) $first->createRealUrl(), $firstDocument->documentURI);
        $this->assertSame($first, Module::resolveToExecutable($first->createUrl()));
        
        $second = Module::resolveToExecutable($url);
        $secondDocument = $second->lookupDefaultResult()->lookupDOMWriter()->toDocument();
        $secondRoot = $secondDocument->documentElement;
        $this->assertInstanceOf(DOMElement::class, $secondRoot);
        $this->assertNotSame($first, $second);
        $this->assertNotSame($firstDocument, $secondDocument);
        $this->assertSame('https://example.test/', $secondRoot->getAttribute('url'));
        $this->assertSame(Domain::NS_RUNTIME, $secondRoot->namespaceURI);
        $this->assertSame((string) $second->createRealUrl(), $secondDocument->documentURI);
        $this->assertSame($secondDocument, Module::resolveToDOMWriter($second->createUrl())->toDocument());
        
        $jsonUrl = $second->createUrl()->withFragment('json');
        $proxyUrl = $second->createUrl()->withPath('/current-sitemap/json');
        $json = Module::resolveToResult($jsonUrl);
        $proxy = Module::resolveToResult($proxyUrl);
        $this->assertNotSame($json, $proxy);
        $this->assertSame($json->lookupStringWriter(), $proxy->lookupStringWriter());
        foreach (['/sites', '/sitemap-generator/sites'] as $path) {
            $this->assertSame($secondDocument, Module::resolveToDOMWriter($url->withPath($path))->toDocument());
        }
        $this->assertSame($proxy, Module::resolveToResult($url->withPath('/current-sitemap/json')));
        $this->assertContains('/section/child/nested/', json_decode($json->lookupStringWriter()->toString(), true, 512, JSON_THROW_ON_ERROR));
    }
}
