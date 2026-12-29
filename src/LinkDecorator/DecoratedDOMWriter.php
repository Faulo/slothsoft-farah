<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\LinkDecorator;

use DOMDocument;
use DOMElement;
use Ds\Set;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;

/**
 * DOM writer decorator that rewrites links in generated DOM output.
 *
 * @author Daniel Schulz
 * @since 2018-04-27
 */
final readonly class DecoratedDOMWriter implements DOMWriterInterface {
    
    private DOMWriterInterface $source;
    
    /** @var Set<FarahUrl> */
    private Set $stylesheets;
    
    /** @var Set<FarahUrl> */
    private Set $scripts;
    
    /** @var Set<FarahUrl> */
    private Set $modules;
    
    /** @var Set<FarahUrl> */
    private Set $contents;
    
    /**
     * @param iterable<FarahUrl> $stylesheets
     * @param iterable<FarahUrl> $scripts
     * @param iterable<FarahUrl> $modules
     * @param iterable<FarahUrl> $contents
     */
    public function __construct(DOMWriterInterface $source, iterable $stylesheets, iterable $scripts, iterable $modules, iterable $contents) {
        $this->source = $source;
        $this->stylesheets = new Set($stylesheets);
        $this->scripts = new Set($scripts);
        $this->modules = new Set($modules);
        $this->contents = new Set($contents);
    }
    
    private function hasLinks(): bool {
        return ! $this->stylesheets->isEmpty() or ! $this->scripts->isEmpty() or ! $this->modules->isEmpty() or ! $this->contents->isEmpty();
    }
    
    public function toElement(DOMDocument $targetDoc): DOMElement {
        $element = $this->source->toElement($targetDoc);
        
        if ($this->hasLinks()) {
            $decorator = DecoratorFactory::createForElement($element);
            $decorator->linkStylesheets(...$this->stylesheets);
            $decorator->linkScripts(...$this->scripts);
            $decorator->linkModules(...$this->modules);
            $decorator->linkContents(...$this->contents);
        }
        
        return $element;
    }
    
    public function toDocument(): DOMDocument {
        $document = $this->source->toDocument();
        
        if ($this->hasLinks()) {
            // The same source can be embedded without these links.
            $document = clone $document;
            $decorator = DecoratorFactory::createForDocument($document);
            $decorator->linkStylesheets(...$this->stylesheets);
            $decorator->linkScripts(...$this->scripts);
            $decorator->linkModules(...$this->modules);
            $decorator->linkContents(...$this->contents);
        }
        
        return $document;
    }
}
