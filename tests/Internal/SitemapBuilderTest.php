<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use DOMDocument;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Executable\Executable;

/**
 * SitemapBuilderTest
 *
 * @see SitemapBuilder
 *
 * @internal
 */
final class SitemapBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(SitemapBuilder::class), "Failed to load class 'Slothsoft\Farah\Internal\SitemapBuilder'!");
    }
    
    /** @throws \Exception */
    #[Test]
    #[RunInSeparateProcess]
    public function testExecutablesOwnTheirSitemapDocumentsAndUris(): void {
        $source = new DOMDocument();
        $source->loadXML('<domain xmlns="' . DOMHelper::NS_FARAH_SITES . '" name="example.test"><page name="hello"/></domain>');
        $source->documentURI = 'farah://test@test/source';
        $original = $source->saveXML();
        $writer = $this->createMock(DOMWriterInterface::class);
        $writer->expects($this->once())->method('toDocument')->willReturn($source);
        $sourceUrl = SitemapSourceBuilder::register($writer);
        
        $firstArgs = FarahUrlArguments::createFromValueList(['sitemap' => $sourceUrl, 'scheme' => 'http']);
        $secondArgs = $firstArgs->withArgument('scheme', 'https');
        $firstUrl = FarahUrl::createFromComponents('test@test', '/current-sitemap', $firstArgs);
        $secondUrl = FarahUrl::createFromComponents('test@test', '/current-sitemap', $secondArgs);
        $context = $this->createMock(AssetInterface::class);
        $context->expects($this->exactly(2))->method('createUrl')->willReturnOnConsecutiveCalls($firstUrl, $secondUrl);
        $context->method('createRealUrl')->willReturnCallback(static fn($args) => FarahUrl::createFromComponents('test@test', '/current-sitemap', $args));
        $builder = new SitemapBuilder();
        $firstStrategies = $builder->buildExecutableStrategies($context, $firstArgs, new SitemapArguments($sourceUrl, 'http'));
        $secondStrategies = $builder->buildExecutableStrategies($context, $secondArgs, new SitemapArguments($sourceUrl, 'https'));
        
        $firstExecutable = new Executable($context, $firstArgs, $firstStrategies);
        $secondExecutable = new Executable($context, $secondArgs, $secondStrategies);
        $first = $firstExecutable->lookupDefaultResult()->lookupDOMWriter()->toDocument();
        $second = $secondExecutable->lookupDefaultResult()->lookupDOMWriter()->toDocument();
        foreach ([$firstExecutable, $secondExecutable] as $executable) {
            $json = $executable->lookupResult('json')->lookupStringWriter()->toString();
            $this->assertContains('/hello/', json_decode($json, true, 512, JSON_THROW_ON_ERROR));
        }
        
        $this->assertNotSame($first, $second);
        $this->assertSame('http://example.test/', $first->documentElement?->getAttribute('url'));
        $this->assertSame('https://example.test/', $second->documentElement?->getAttribute('url'));
        $this->assertSame((string) $firstUrl, $first->documentURI);
        $this->assertSame((string) $secondUrl, $second->documentURI);
        $this->assertSame('farah://test@test/source', $source->documentURI);
        $this->assertSame($original, $source->saveXML());
    }
    
}
