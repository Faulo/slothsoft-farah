<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Kernel;

/** @internal */
final class SitemapNormalizationParameterFilterTest extends TestCase {
    #[Test]
    #[RunInSeparateProcess]
    public function testSanitizesInputsBeforeBinding(): void {
        $url = FarahUrl::createFromReference('farah://test@unregistered/source?lang=de#configuration');
        Kernel::setCurrentSitemap($url);
        Kernel::setCurrentRequest(new ServerRequest('GET', 'http://example.test/'));
        $filter = new SitemapNormalizationParameterFilter();
        $sanitizers = [...$filter->getValueSanitizers()];
        $this->assertTrue($filter->isAllowedName('sitemap'));
        $this->assertTrue($filter->isAllowedName('scheme'));
        $this->assertFalse($filter->isAllowedName('unused'));
        
        $defaults = $filter->bindArguments([
            'sitemap' => $sanitizers['sitemap']->apply(null),
            'scheme' => $sanitizers['scheme']->apply(null)
        ]);
        $this->assertSame($url, $defaults->sitemap);
        $this->assertSame('http', $defaults->scheme);
        $this->assertSame($url, $sanitizers['sitemap']->apply((string) $url));
        $this->assertSame('farah://test@unregistered/other', (string) $sanitizers['sitemap']->apply('/other'));
        $this->assertSame($url, $sanitizers['sitemap']->apply([]));
        $this->assertSame($url, $sanitizers['sitemap']->apply(''));
        $this->assertSame('https', $sanitizers['scheme']->apply('HTTPS'));
        $this->assertSame('http', $sanitizers['scheme']->apply('ftp'));
        $this->assertSame('http', $sanitizers['scheme']->apply([]));
        
        // Binding packages the values as supplied, without reading Kernel again.
        Kernel::clearCurrentSitemap();
        Kernel::setCurrentRequest(new ServerRequest('GET', 'https://other.test/'));
        $bound = $filter->bindArguments(['sitemap' => $url, 'scheme' => 'http']);
        $this->assertSame($url, $bound->sitemap);
        $this->assertSame('http', $bound->scheme);
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testMissingConfigurationUsesLocalhostAndHttps(): void {
        Kernel::clearCurrentSitemap();
        $sanitizers = [...(new SitemapNormalizationParameterFilter())->getValueSanitizers()];
        $this->assertNull($sanitizers['sitemap']->apply(null));
        $this->assertNull($sanitizers['sitemap']->apply(''));
        $this->assertSame('https', $sanitizers['scheme']->apply(null));
        $this->assertSame('http', $sanitizers['scheme']->apply('HTTP'));
        Kernel::setCurrentRequest(new ServerRequest('GET', 'farah://test@example/source'));
        $this->assertSame('https', $sanitizers['scheme']->apply(null));
    }
}
