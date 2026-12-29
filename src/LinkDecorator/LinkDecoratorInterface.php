<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\LinkDecorator;

use DOMDocument;
use Slothsoft\Farah\FarahUrl\FarahUrl;

/**
 * Adds asset references and embedded content to a target DOM document.
 *
 * @author Daniel Schulz
 * @internal
 */
interface LinkDecoratorInterface {
    
    /**
     * Select the document that will receive subsequent decorations.
     */
    public function setTarget(DOMDocument $document): void;
    
    /**
     * Add references to the supplied stylesheet assets.
     */
    public function linkStylesheets(FarahUrl ...$stylesheets): void;
    
    /**
     * Add references to the supplied script assets.
     */
    public function linkScripts(FarahUrl ...$scripts): void;
    
    /**
     * Add references to the supplied JavaScript module assets.
     */
    public function linkModules(FarahUrl ...$modules): void;
    
    /**
     * Embed the supplied content assets in the target document.
     */
    public function linkContents(FarahUrl ...$modules): void;
}
