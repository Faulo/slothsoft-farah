<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use DOMDocument;
use DOMElement;
use DOMException;
use LogicException;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Farah\Exception\EmptySitemapException;
use Slothsoft\Farah\Exception\MalformedDocumentException;
use Slothsoft\Farah\Module\Module;
use Slothsoft\Farah\Sites\Domain;

/**
 * Preserves legacy sitemap derivation independently of runtime optimizations.
 *
 * @internal
 */
final readonly class LegacySitemapNormalizer {
    /** @throws DOMException */
    public function normalize(DOMDocument $source, string $scheme): DOMDocument {
        $document = clone $source;
        $root = $document->documentElement ?? throw new EmptySitemapException($source->documentURI ?? '');
        $this->expandIncludes($document);
        $baseUrl = $scheme . '://' . $root->getAttribute('name');
        $this->setTitle($root);
        $root->setAttribute('uri', '/');
        $root->setAttribute('url', $baseUrl . '/');
        
        $xpath = DOMHelper::loadXPath($document, DOMHelper::XPATH_SLOTHSOFT);
        $nodes = $xpath->query('//sfs:page | //sfs:file');
        if ($nodes === false) {
            throw new LogicException('Failed to query sitemap pages.');
        }
        foreach ($nodes as $node) {
            if (! $node instanceof DOMElement) {
                throw new LogicException('Expected a sitemap element.');
            }
            if ($node->hasAttribute('ext')) {
                $uri = $node->getAttribute('ext');
            } else {
                $parent = $node->parentNode;
                if (! $parent instanceof DOMElement) {
                    throw new MalformedDocumentException($node->baseURI ?? '');
                }
                $uri = $parent->getAttribute('uri') . $node->getAttribute('name') . ($node->localName === Domain::TAG_FILE
                        ? ''
                        : '/');
            }
            $this->setTitle($node);
            $node->setAttribute('uri', $uri);
            $node->setAttribute('url', $baseUrl . $uri);
        }
        
        return $document;
    }
    
    /** @throws DOMException */
    private function expandIncludes(DOMDocument $document): void {
        $xpath = DOMHelper::loadXPath($document, DOMHelper::XPATH_SLOTHSOFT);
        $domain = null;
        while ($nodes = $xpath->query('//sfs:include-pages') and $nodes->length) {
            $domain ??= new Domain($document);
            foreach ($nodes as $node) {
                if (! $node instanceof DOMElement) {
                    throw new LogicException('Expected a sitemap include element.');
                }
                $result = Module::resolveToDOMWriter($domain->lookupAssetUrl($node));
                $includedRoot = $result->toElement($document);
                $fragment = $document->createDocumentFragment();
                // Keep the imported root alive while transferring its children.
                foreach ([...$includedRoot->childNodes] as $child) {
                    $fragment->appendChild($child);
                }
                $node->parentNode?->replaceChild($fragment, $node);
            }
        }
    }
    
    /** @throws DOMException */
    private function setTitle(DOMElement $node): void {
        if (! $node->hasAttribute('title')) {
            $node->setAttribute('title', $node->getAttribute('name'));
        }
    }
    
}

