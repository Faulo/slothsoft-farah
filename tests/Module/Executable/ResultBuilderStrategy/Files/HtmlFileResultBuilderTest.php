<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\Files;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Executable\Executable;
use Slothsoft\Farah\Module\Executable\ExecutableInterface;
use Slothsoft\Farah\Module\Result\ResultInterface;
use SplFileInfo;

/**
 * HtmlFileResultBuilderTest
 *
 * @see HtmlFileResultBuilder
 *
 * @internal
 */
final class HtmlFileResultBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(HtmlFileResultBuilder::class), "Failed to load class 'Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\Files\HtmlFileResultBuilder'!");
    }
    
    #[Test]
    public function test_buildResultStrategies_serializesHtmlAsXhtmlForXmlStream(): void {
        $url = FarahUrl::createFromReference('farah://slothsoft@test-module/page-html#xml');
        $sut = new HtmlFileResultBuilder(
            $url,
            new SplFileInfo(__DIR__ . '/../../../../../test-files/test-module/page-html.html')
        );
        $context = $this->createMock(ExecutableInterface::class);
        $result = $this->createMock(ResultInterface::class);
        $type = Executable::resultIsXml();
        $streamBuilder = $sut->buildResultStrategies($context, $type)->streamBuilder;
        $body = $streamBuilder->buildStringWriter($result)->toString();
        
        $document = $sut->toDocument();
        $this->assertInstanceOf(\DOMElement::class, $document->documentElement);
        $this->assertSame(DOMHelper::NS_HTML, $document->documentElement->namespaceURI);
        $this->assertSame('application/xhtml+xml', $streamBuilder->buildStreamMimeType($result));
        $this->assertSame((string) $url->withFragment(''), $streamBuilder->buildDOMWriter($result)->toDocument()->documentURI);
        $this->assertStringStartsWith('<?xml', $body);
        $this->assertStringContainsString('xmlns="http://www.w3.org/1999/xhtml"', $body);
        $this->assertStringContainsString('<br/>', $body);
    }
}
