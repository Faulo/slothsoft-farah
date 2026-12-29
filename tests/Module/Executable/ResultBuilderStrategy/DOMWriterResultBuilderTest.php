<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy;

use DOMDocument;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\IO\Writable\Delegates\DOMWriterFromDocumentDelegate;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Executable\ExecutableInterface;
use Slothsoft\Farah\Module\Result\ResultInterface;

/**
 * DOMWriterResultBuilderTest
 *
 * @see DOMWriterResultBuilder
 *
 * @internal
 */
final class DOMWriterResultBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(DOMWriterResultBuilder::class), "Failed to load class 'Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\DOMWriterResultBuilder'!");
    }
    
    #[Test]
    public function testBothStreamsPreserveTheSharedDocumentsUri(): void {
        $document = new DOMDocument();
        $document->loadXML('<html xmlns="http://www.w3.org/1999/xhtml" lang="en"><body /></html>');
        $document->documentURI = 'file:///source.xhtml';
        $writer = new DOMWriterFromDocumentDelegate(function () use ($document): DOMDocument {
            return $document;
        });
        $sut = new DOMWriterResultBuilder($writer, 'page');
        $defaultType = FarahUrlStreamIdentifier::createEmpty();
        $htmlType = FarahUrlStreamIdentifier::createHtml();
        $context = $this->createMock(ExecutableInterface::class);
        $context->expects($this->never())->method('createRealUrl');
        $result = $this->createMock(ResultInterface::class);
        
        $this->assertSame($htmlType, $sut->normalizeStreamIdentifier($context, $htmlType));
        $default = $sut->buildResultStrategies($context, $defaultType)->streamBuilder;
        $html = $sut->buildResultStrategies($context, $htmlType)->streamBuilder;
        $this->assertSame('file:///source.xhtml', $document->documentURI);
        
        $this->assertSame('application/xhtml+xml', $default->buildStreamMimeType($result));
        $this->assertSame($document, $default->buildDOMWriter($result)->toDocument());
        $this->assertSame('file:///source.xhtml', $document->documentURI);
        
        $this->assertSame('text/html', $html->buildStreamMimeType($result));
        $this->assertSame($document, $html->buildDOMWriter($result)->toDocument());
        $this->assertSame('file:///source.xhtml', $document->documentURI);
    }
}
