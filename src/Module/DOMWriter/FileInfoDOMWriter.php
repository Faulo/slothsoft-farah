<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\DOMWriter;

use DOMDocument;
use DOMElement;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Core\IO\Writable\Traits\DOMWriterDocumentFromElementTrait;
use SplFileInfo;

/**
 * DOM writer adapter for loading XML from a file.
 *
 * @author Daniel Schulz
 * @since 2018-06-25
 * @internal
 */
final readonly class FileInfoDOMWriter implements DOMWriterInterface {
    use DOMWriterDocumentFromElementTrait;
    
    private SplFileInfo $file;
    
    public function __construct(SplFileInfo $file) {
        $this->file = $file;
    }
    
    public function toElement(DOMDocument $targetDoc): DOMElement {
        $node = $targetDoc->createElement($this->file->getType());
        $node->setAttribute('name', $this->file->getFilename());
        if ($this->file->isFile()) {
            $node->setAttribute('size', (string) $this->file->getSize());
            $node->setAttribute('modification-time', (string) $this->file->getMTime());
            $node->setAttribute('modification-date', date(DATE_W3C, $this->file->getMTime()));
        }
        
        return $node;
    }
}