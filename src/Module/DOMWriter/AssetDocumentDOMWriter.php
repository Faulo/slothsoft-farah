<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\DOMWriter;

use DOMDocument;
use DOMElement;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Core\IO\Writable\Traits\DOMWriterDocumentFromElementTrait;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Module;

/**
 * DOM writer that embeds a Farah asset document into generated output.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 */
final readonly class AssetDocumentDOMWriter implements DOMWriterInterface {
    use DOMWriterDocumentFromElementTrait;
    
    private FarahUrl $url;
    
    private string $name;
    
    public function __construct(FarahUrl $url, ?string $name = null, private bool $parentEmitsLinks = false) {
        $this->url = $url;
        $this->name = $name ?? $url->getAssetPath()->getName();
    }
    
    public function toElement(DOMDocument $targetDoc): DOMElement {
        $url = (string) $this->url;
        $writer = Module::resolveToDOMWriter($this->url->withStreamIdentifier(FarahUrlStreamIdentifier::createXml()));
        $childNode = $this->parentEmitsLinks && $writer instanceof LinkedDocumentCache
            ? $writer->toEmbeddedElement($targetDoc)
            : $writer->toElement($targetDoc);
        
        $node = $targetDoc->createElementNS(DOMHelper::NS_FARAH_MODULE, 'sfm:document-info');
        
        if ($childNode->namespaceURI === null) {
            $node->setAttribute('xmlns', '');
        }
        
        $node->setAttribute('version', '1.1');
        $node->setAttribute('name', $this->name);
        $node->setAttribute('url', $url);
        $node->setAttribute('href', (string) $this->url->toAssetHref());
        
        $node->appendChild($childNode);
        
        return $node;
    }
}
