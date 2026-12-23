<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use DOMDocument;
use DOMElement;
use DOMXPath;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Farah\Exception\EmptySitemapException;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Kernel;

/**
 * SitemapWriterTest
 *
 * @see SitemapWriter
 *
 * @internal
 */
final class SitemapWriterTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(SitemapWriter::class), "Failed to load class 'Slothsoft\Farah\Internal\SitemapWriter'!");
    }
    
    /** @return iterable<string, array{bool}> */
    public static function loadFailures(): iterable {
        yield 'empty document' => [false];
        yield 'writer exception' => [true];
    }
    
    /** @throws \DOMException */
    #[Test]
    #[DataProvider('loadFailures')]
    #[RunInSeparateProcess]
    public function testFailedLoadCanBeRetried(bool $isThrowing): void {
        $document = new DOMDocument();
        $xml = '<domain xmlns="' . DOMHelper::NS_FARAH_SITES . '" name="example.test"><page name="hello"/></domain>';
        $writer = $this->createMock(DOMWriterInterface::class);
        $attempts = 0;
        $writer->expects($this->exactly($isThrowing ? 2 : 1))->method('toDocument')->willReturnCallback(function () use (&$attempts, $document, $isThrowing): DOMDocument {
            if (++$attempts === 1) {
                if ($isThrowing) {
                    throw new RuntimeException('First load failed');
                }
                return $document;
            }
            return $document;
        });
        $sourceUrl = SitemapSourceBuilder::register($writer);
        $sitemap = new SitemapWriter(FarahUrl::createFromReference('farah://test@test/current-sitemap'), new SitemapArguments($sourceUrl, 'http'));
        try {
            $sitemap->toDocument();
            $this->fail('The first sitemap load must fail.');
        } catch (RuntimeException $e) {
            if (! $isThrowing) {
                $this->assertInstanceOf(EmptySitemapException::class, $e);
            }
        }
        $document->loadXML($xml);
        $actual = $sitemap->toDocument();
        $this->assertNotSame($document, $actual);
        $this->assertSame($actual, $sitemap->toDocument());
        $this->assertSame('http://example.test/hello/', (new DOMXPath($actual))->evaluate('string(//*[@name="hello"]/@url)'));
        $this->assertSame('', (new DOMXPath($document))->evaluate('string(//*[@name="hello"]/@url)'));
    }
    
    /** @throws \DOMException */
    #[Test]
    #[RunInSeparateProcess]
    public function testMissingConfigurationBuildsDefaultSitemap(): void {
        Kernel::clearCurrentSitemap();
        $writer = new SitemapWriter(FarahUrl::createFromReference('farah://test@test/current-sitemap'), new SitemapArguments(null, 'https'));
        $document = $writer->toDocument();
        $root = $document->documentElement;
        $this->assertInstanceOf(DOMElement::class, $root);
        $this->assertSame('localhost', $root->getAttribute('name'));
        $this->assertSame('/', $root->getAttribute('uri'));
        $this->assertSame('https://localhost/', $root->getAttribute('url'));
        $this->assertSame('farah://test@test/current-sitemap', $document->documentURI);
        $this->assertSame($document, $writer->toDocument());
    }
    
    /** @throws \DOMException */
    #[Test]
    #[RunInSeparateProcess]
    public function testConfiguredSourcePreservesArgumentsAndStream(): void {
        $default = new DOMDocument();
        $default->loadXML('<domain xmlns="' . DOMHelper::NS_FARAH_SITES . '" name="default.test" version="1.1"/>');
        $selected = new DOMDocument();
        $selected->loadXML('<domain xmlns="' . DOMHelper::NS_FARAH_SITES . '" name="selected.test" version="1.1"/>');
        $defaultWriter = $this->createStub(DOMWriterInterface::class);
        $defaultWriter->method('toDocument')->willReturn($default);
        $selectedWriter = $this->createStub(DOMWriterInterface::class);
        $selectedWriter->method('toDocument')->willReturn($selected);
        $sourceUrl = SitemapSourceBuilder::register($defaultWriter, $selectedWriter)->withQuery('lang=de')->withFragment('configuration');
        Kernel::setCurrentSitemap($sourceUrl);
        
        $writer = new SitemapWriter(FarahUrl::createFromReference('farah://test@test/current-sitemap'), new SitemapArguments($sourceUrl, 'https'));
        $document = $writer->toDocument();
        $this->assertSame('selected.test', $document->documentElement?->getAttribute('name'));
        $this->assertSame('de', SitemapSourceBuilder::$lastArguments?->get('lang'));
        $this->assertSame($sourceUrl, Kernel::getCurrentSitemap());
    }
    
}
