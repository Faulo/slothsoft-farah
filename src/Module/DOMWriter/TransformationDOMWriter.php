<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\DOMWriter;

use DOMDocument;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Core\IO\Writable\Traits\DOMWriterElementFromDocumentTrait;
use Slothsoft\Farah\Exception\EmptyTransformationException;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Manifest\ManifestVocabulary;

/**
 * DOM writer that applies an XSLT transformation to a source document.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 */
final readonly class TransformationDOMWriter implements DOMWriterInterface {
    use DOMWriterElementFromDocumentTrait;
    
    public function __construct(private DOMWriterInterface $source, private DOMWriterInterface $template, private ?FarahUrl $url = null) {
    }
    
    public function toDocument(): DOMDocument {
        $dom = new DOMHelper();
        
        $resultDoc = $dom->transformToDocument($this->source, $this->template);
        
        if (! $resultDoc->documentElement) {
            throw new EmptyTransformationException($this->source->toDocument()->documentElement?->getAttribute(ManifestVocabulary::ATTR_ID) ?? '', $this->template->toDocument()->documentURI);
        }
        
        if ($this->url !== null) {
            $resultDoc->documentURI = (string) $this->url;
        }
        return $resultDoc;
    }
}

