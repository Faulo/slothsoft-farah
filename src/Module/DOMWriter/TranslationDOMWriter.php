<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\DOMWriter;

use DOMDocument;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Core\IO\Writable\Traits\DOMWriterElementFromDocumentTrait;
use Slothsoft\Farah\Dictionary;
use Slothsoft\Farah\FarahUrl\FarahUrl;

/**
 * DOM writer that translates a Farah document with a dictionary language.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 * @internal
 */
final readonly class TranslationDOMWriter implements DOMWriterInterface {
    use DOMWriterElementFromDocumentTrait;
    
    public function __construct(private DOMWriterInterface $source, private Dictionary $dictionary, private ?FarahUrl $legacyContext) {
    }
    
    public function toDocument(): DOMDocument {
        return $this->dictionary->render($this->source, $this->legacyContext);
    }
}

