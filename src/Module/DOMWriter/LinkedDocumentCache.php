<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\DOMWriter;

use DOMDocument;
use DOMElement;
use Slothsoft\Core\IO\Writable\Decorators\DOMWriterMemoryCache;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Core\IO\Writable\Traits\DOMWriterElementFromDocumentTrait;
use Slothsoft\Farah\LinkDecorator\DecoratedDOMWriter;
use Slothsoft\Farah\Module\Asset\LinkInstructionCollection;

/**
 * Shares one transformation between standalone output and parents that emit its links.
 *
 * @internal
 */
final readonly class LinkedDocumentCache implements DOMWriterInterface {
    use DOMWriterElementFromDocumentTrait;
    
    private DOMWriterMemoryCache $embedded;
    
    private DOMWriterMemoryCache $standalone;
    
    public function __construct(DOMWriterInterface $source, LinkInstructionCollection $links) {
        $this->embedded = new DOMWriterMemoryCache($source);
        $this->standalone = new DOMWriterMemoryCache(new DecoratedDOMWriter($this->embedded, $links->stylesheetUrls, $links->scriptUrls, $links->moduleUrls, $links->contentUrls));
    }
    
    public function toDocument(): DOMDocument {
        return $this->standalone->toDocument();
    }
    
    public function toEmbeddedElement(DOMDocument $target): DOMElement {
        return $this->embedded->toElement($target);
    }
}
