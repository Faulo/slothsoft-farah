<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Sites;

use DOMDocument;
use DOMElement;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Farah\Exception\EmptySitemapException;

/**
 * DomainTest
 *
 * @see Domain
 *
 * @internal
 */
final class DomainTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(Domain::class), "Failed to load class 'Slothsoft\Farah\Sites\Domain'!");
    }
    
    #[Test]
    public function testMissingRootThrows(): void {
        $document = new DOMDocument();
        $document->loadXML('<domain/>');
        $domain = new Domain($document);
        $root = $domain->getDomainNode();
        $document->removeChild($root);
        $this->expectException(EmptySitemapException::class);
        $domain->getDomainNode();
    }
    
    #[Test]
    public function testSetCurrentPageNodeReplacesAllMarkers(): void {
        $document = new DOMDocument();
        $document->loadXML('<domain xmlns="' . DOMHelper::NS_FARAH_SITES . '" current="1"><page name="first" current="1"/><page name="second"/></domain>');
        $domain = new Domain($document);
        $pageNodes = $domain->getXPath()->query('//*[@name="second"]');
        $this->assertNotFalse($pageNodes);
        $pageNode = $pageNodes->item(0);
        $this->assertInstanceOf(DOMElement::class, $pageNode);
        
        $domain->setCurrentPageNode($pageNode);
        
        $currentNodes = $domain->getXPath()->query('//*[@current]');
        $this->assertNotFalse($currentNodes);
        $this->assertCount(1, $currentNodes);
        $this->assertSame($pageNode, $currentNodes->item(0));
    }
    
    #[Test]
    public function testSetCurrentPageNodeRejectsForeignNode(): void {
        $domainDocument = new DOMDocument();
        $domainDocument->loadXML('<domain xmlns="' . DOMHelper::NS_FARAH_SITES . '"/>');
        $foreignDocument = new DOMDocument();
        $foreignDocument->loadXML('<page xmlns="' . DOMHelper::NS_FARAH_SITES . '"/>');
        
        $this->assertInstanceOf(DOMElement::class, $foreignDocument->documentElement);
        $this->expectException(InvalidArgumentException::class);
        (new Domain($domainDocument))->setCurrentPageNode($foreignDocument->documentElement);
    }
}
