<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\DOMWriter;

use DOMDocument;
use DOMElement;
use Ds\Set;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Core\IO\Writable\Traits\DOMWriterElementFromDocumentTrait;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Module;

/**
 * DOM writer that embeds included Farah documents into a result document.
 *
 * @author Daniel Schulz
 * @since 2025-11-13
 * @internal
 */
final class EmbedIncludesDOMWriter implements DOMWriterInterface {
    use DOMWriterElementFromDocumentTrait;
    
    private readonly DOMWriterInterface $source;
    
    private readonly FarahUrl $url;
    
    private ?DOMDocument $document = null;
    
    public function __construct(DOMWriterInterface $source, FarahUrl $url) {
        $this->source = $source;
        $this->url = $url;
    }
    
    public function toDocument(): DOMDocument {
        if ($this->document === null) {
            $this->document = $this->source->toDocument();
            self::embedIncludes($this->document, $this->url);
        }
        
        return $this->document;
    }
    
    public static function embedIncludes(DOMDocument $document, FarahUrl $base): void {
        $root = $document->documentElement;
        if ($root === null) {
            return;
        }
        $urls = new Set();
        $urls->add($base);
        
        $xpath = DOMHelper::loadXPath($document, DOMHelper::XPATH_W3C);
        
        do {
            $includeNodes = $xpath->evaluate('/*/xsl:include[@href]');
            
            /** @var DOMElement $includeNode */
            foreach ($includeNodes as $includeNode) {
                $href = $includeNode->getAttribute('href');
                $url = FarahUrl::createFromReference($href);
                
                if (! $urls->contains($url)) {
                    $urls->add($url);
                    
                    $includedNode = Module::resolveToDOMWriter($url)->toElement($document);
                    while ($node = $includedNode->firstChild) {
                        $root->insertBefore($node, $includeNode);
                    }
                }
                $root->removeChild($includeNode);
            }
        } while (count($includeNodes));
    }
}
