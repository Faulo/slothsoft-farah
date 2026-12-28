<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\DOMWriter;

use DOMDocument;
use Ds\Vector;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Core\IO\Writable\Traits\DOMWriterElementFromDocumentTrait;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Asset\AssetInterface;

/**
 * DOM writer that serializes Farah asset fragment metadata.
 *
 * @author Daniel Schulz
 * @since 2018-06-28
 */
final readonly class AssetFragmentDOMWriter implements DOMWriterInterface {
    use DOMWriterElementFromDocumentTrait;
    
    /** @var Vector<DOMWriterInterface> */
    private Vector $children;
    
    public function __construct(private FarahUrl $url) {
        $this->children = new Vector();
    }
    
    public function appendChild(DOMWriterInterface $child): void {
        $this->children->push($child);
    }
    
    public function toDocument(): DOMDocument {
        $targetDoc = new DOMDocument();
        $node = $targetDoc->createElementNS(DOMHelper::NS_FARAH_MODULE, 'sfm:fragment-info');
        
        $id = (string) $this->url;
        $targetDoc->documentURI = $id;
        $name = basename((string) $this->url->getAssetPath());
        
        $node->setAttribute('version', '1.1');
        $node->setAttribute('name', $name);
        $node->setAttribute('url', $id);
        $node->setAttribute('href', AssetHref::fromUrl($this->url));
        
        $targetDoc->appendChild($node);
        
        foreach ($this->url->getQueryArguments()->getValueList() as $key => $value) {
            $child = $targetDoc->createElementNS(DOMHelper::NS_FARAH_MODULE, 'sfm:param');
            $child->setAttribute('name', (string) $key);
            if (is_string($value)) {
                $child->setAttribute('value', $value);
            }
            $node->appendChild($child);
        }
        
        foreach ($this->children as $child) {
            $node->appendChild($child->toElement($targetDoc));
        }
        
        return $targetDoc;
    }
}

