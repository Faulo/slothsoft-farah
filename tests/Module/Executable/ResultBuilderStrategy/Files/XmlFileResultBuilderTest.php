<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\Files;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Executable\ExecutableInterface;
use Slothsoft\Farah\Module\Result\ResultInterface;
use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\HTML5DOMWriterStreamBuilder;
use SplFileInfo;

/**
 * XmlFileResultBuilderTest
 *
 * @see XmlFileResultBuilder
 *
 * @internal
 */
final class XmlFileResultBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(XmlFileResultBuilder::class), "Failed to load class 'Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\Files\XmlFileResultBuilder'!");
    }
    
    #[Test]
    public function test_buildResultStrategies_serializesXhtmlAsHtml(): void {
        $url = 'farah://slothsoft@test-module/page-xhtml';
        $sut = $this->createXhtmlBuilder($url);
        $context = $this->createMock(ExecutableInterface::class);
        $result = $this->createMock(ResultInterface::class);
        $type = FarahUrlStreamIdentifier::createHtml();
        $streamBuilder = $sut->buildResultStrategies($context, $type)->streamBuilder;
        $body = $streamBuilder->buildStringWriter($result)->toString();
        
        $this->assertSame($type, $sut->normalizeStreamIdentifier($context, $type));
        $this->assertInstanceOf(HTML5DOMWriterStreamBuilder::class, $streamBuilder);
        $this->assertSame('text/html', $streamBuilder->buildStreamMimeType($result));
        $this->assertSame($url, $streamBuilder->buildDOMWriter($result)->toDocument()->documentURI);
        $this->assertStringStartsWith('<!DOCTYPE html>', $body);
        $this->assertStringNotContainsString('<?xml', $body);
        $this->assertStringContainsString('<br>', $body);
        $this->assertStringContainsString('<script type="module"></script>', $body);
    }
    
    #[Test]
    public function test_buildResultStrategies_serializesEmbeddedXhtmlAsHtml(): void {
        $url = 'farah://slothsoft@test-module/page-xhtml?includes=embed';
        $sut = $this->createXhtmlBuilder($url);
        $context = $this->createMock(ExecutableInterface::class);
        $result = $this->createMock(ResultInterface::class);
        $type = FarahUrlStreamIdentifier::createHtml();
        $streamBuilder = $sut->buildResultStrategies($context, $type)->streamBuilder;
        $body = $streamBuilder->buildStringWriter($result)->toString();
        
        $this->assertInstanceOf(HTML5DOMWriterStreamBuilder::class, $streamBuilder);
        $this->assertSame('text/html', $streamBuilder->buildStreamMimeType($result));
        $this->assertSame($url, $streamBuilder->buildDOMWriter($result)->toDocument()->documentURI);
        $this->assertStringStartsWith('<!DOCTYPE html>', $body);
        $this->assertStringNotContainsString('<?xml', $body);
    }
    
    #[Test]
    public function testHtmlFallsBackToDefaultForGenericXml(): void {
        $sut = new XmlFileResultBuilder(
            FarahUrl::createFromReference('farah://slothsoft@test-module/data'),
            new SplFileInfo(__DIR__ . '/../../../../../test-files/test-module/data.xml'),
            'application/xml'
        );
        
        $context = $this->createMock(ExecutableInterface::class);
        $this->assertSame(FarahUrlStreamIdentifier::createEmpty(), $sut->normalizeStreamIdentifier($context, FarahUrlStreamIdentifier::createHtml()));
    }
    
    private function createXhtmlBuilder(string $url): XmlFileResultBuilder {
        return new XmlFileResultBuilder(
            FarahUrl::createFromReference($url),
            new SplFileInfo(__DIR__ . '/../../../../../test-files/test-module/page-xhtml.xhtml'),
            'application/xhtml+xml'
        );
    }
}
