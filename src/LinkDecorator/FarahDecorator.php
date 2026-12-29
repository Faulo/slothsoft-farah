<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\LinkDecorator;

use DOMDocument;
use DOMElement;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Farah\Exception\MalformedDocumentException;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Manifest\ManifestVocabulary;

/**
 * Link decorator for Farah module XML output.
 *
 * @author Daniel Schulz
 * @since 2018-03-01
 * @internal
 */
final class FarahDecorator implements LinkDecoratorInterface {
    
    private string $namespace = DOMHelper::NS_FARAH_MODULE;
    
    private DOMDocument $targetDocument;
    
    private DOMElement $rootNode;
    
    public function setTarget(DOMDocument $document): void {
        $root = $document->documentElement;
        if ($root === null) {
            throw new MalformedDocumentException($document->documentURI ?? '');
        }
        $this->targetDocument = $document;
        $this->rootNode = $root;
    }
    
    public function linkStylesheets(FarahUrl ...$stylesheets): void {
        foreach ($stylesheets as $url) {
            $href = (string) $url;
            
            $node = $this->targetDocument->createElementNS($this->namespace, ManifestVocabulary::TAG_LINK_STYLESHEET);
            $node->setAttribute(ManifestVocabulary::ATTR_REFERENCE, $href);
            $this->rootNode->appendChild($node);
        }
    }
    
    public function linkScripts(FarahUrl ...$scripts): void {
        foreach ($scripts as $url) {
            $href = (string) $url;
            
            $node = $this->targetDocument->createElementNS($this->namespace, ManifestVocabulary::TAG_LINK_SCRIPT);
            $node->setAttribute(ManifestVocabulary::ATTR_REFERENCE, $href);
            $this->rootNode->appendChild($node);
        }
    }
    
    public function linkModules(FarahUrl ...$modules): void {
        foreach ($modules as $url) {
            $href = (string) $url;
            
            $node = $this->targetDocument->createElementNS($this->namespace, ManifestVocabulary::TAG_LINK_MODULE);
            $node->setAttribute(ManifestVocabulary::ATTR_REFERENCE, $href);
            $this->rootNode->appendChild($node);
        }
    }
    
    public function linkContents(FarahUrl ...$modules): void {
        foreach ($modules as $url) {
            $href = (string) $url;
            
            $node = $this->targetDocument->createElementNS($this->namespace, ManifestVocabulary::TAG_LINK_CONTENT);
            $node->setAttribute(ManifestVocabulary::ATTR_REFERENCE, $href);
            $this->rootNode->appendChild($node);
        }
    }
}

