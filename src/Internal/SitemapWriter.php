<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use DOMDocument;
use DOMException;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Core\IO\Writable\Traits\DOMWriterElementFromDocumentTrait;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Module;

/**
 * Owns an executable's canonical sitemap URL and memoized derived document.
 *
 * @internal
 */
final class SitemapWriter implements DOMWriterInterface {
    use DOMWriterElementFromDocumentTrait;
    
    private ?DOMDocument $document = null;
    
    public function __construct(private readonly FarahUrl $url, private readonly SitemapArguments $args) {
    }
    
    /** @throws DOMException */
    public function toDocument(): DOMDocument {
        return $this->document ??= $this->loadDocument();
    }
    
    /** @throws DOMException */
    private function loadDocument(): DOMDocument {
        if ($this->args->sitemap === null) {
            $source = new DOMDocument();
            $node = $source->createElementNS(DOMHelper::NS_FARAH_SITES, 'domain');
            $node->setAttribute('name', 'localhost');
            $node->setAttribute('version', '1.1');
            $node->setAttribute('title', 'No sitemap configured.');
            $source->appendChild($node);
        } else {
            $source = Module::resolveToDOMWriter($this->args->sitemap)->toDocument();
        }
        $document = (new SitemapNormalizer())->normalize($source, $this->args->scheme);
        $document->documentURI = (string) $this->url;
        return $document;
    }
    
}
