<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use DOMDocument;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Module;

/**
 * RequestBuilderTest
 *
 * @see RequestBuilder
 *
 * @internal
 */
final class RequestBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(RequestBuilder::class), 'Failed to load class ' . RequestBuilder::class . '.');
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testBothStreamsShareADocumentWithItsOwnUri(): void {
        $url = FarahUrl::createFromReference('farah://slothsoft@farah/current-request');
        $default = Module::resolveToResult($url);
        $html = Module::resolveToResult($url->withFragment('html'));
        $parent = new DOMDocument();
        $parent->documentURI = 'file:///parent.xml';
        
        $element = $default->lookupDOMWriter()->toElement($parent);
        
        $this->assertSame($parent, $element->ownerDocument);
        $this->assertSame('file:///parent.xml', $parent->documentURI);
        $this->assertSame($url->withFragment('html'), $html->createRealUrl());
        $this->assertNotSame($default, $html);
        $document = $default->lookupDOMWriter()->toDocument();
        $this->assertSame($document, $html->lookupDOMWriter()->toDocument());
        $this->assertSame((string) $url, $document->documentURI);
    }
}
