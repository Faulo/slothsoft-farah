<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\DOMWriter;

use DOMDocument;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Core\IO\Writable\Traits\DOMWriterElementFromDocumentTrait;

/**
 * DOM writer adapter for an existing DOMDocument.
 *
 * @author Daniel Schulz
 * @since 2025-09-15
 */
final readonly class DOMDocumentDOMWriter implements DOMWriterInterface {
    use DOMWriterElementFromDocumentTrait;
    
    private DOMDocument $document;
    
    public function __construct(DOMDocument $document) {
        $this->document = $document;
    }
    
    public function toDocument(): DOMDocument {
        return $this->document;
    }
}