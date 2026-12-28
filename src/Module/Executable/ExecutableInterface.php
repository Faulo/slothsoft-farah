<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable;

use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Asset\LinkInstructionCollection;
use Slothsoft\Farah\Module\Asset\UseInstructionCollection;
use Slothsoft\Farah\Module\Result\ResultInterface;

/**
 * Resolves an asset with canonical arguments into stream-specific results.
 */
interface ExecutableInterface {
    
    /**
     * Return the canonical sanitized arguments identifying this executable.
     */
    public function getUrlArguments(): FarahUrlArguments;
    
    /**
     * Build the executable URL with the supplied stream identifier.
     */
    public function createUrl(FarahUrlStreamIdentifier|string|null $fragment = null): FarahUrl;
    
    /**
     * Build the executable URL with the supplied stream and follow manifest references.
     */
    public function createRealUrl(FarahUrlStreamIdentifier|string|null $fragment = null): FarahUrl;
    
    /**
     * Return the canonical local identifier without building the result.
     */
    public function normalizeStreamIdentifier(FarahUrlStreamIdentifier $requested): FarahUrlStreamIdentifier;
    
    /**
     * Resolve the requested stream, reusing the default result when the builder treats them as equivalent.
     */
    public function lookupResult(FarahUrlStreamIdentifier|string $type): ResultInterface;
    
    /**
     * Resolve the executable result for the default stream.
     */
    public function lookupDefaultResult(): ResultInterface;
    
    /**
     * Resolve the executable result for the xml stream.
     */
    public function lookupXmlResult(): ResultInterface;
    
    /**
     * Resolve the manifest, document, and template instructions for this executable.
     */
    public function lookupUseInstructions(): UseInstructionCollection;
    
    /**
     * Resolve the stylesheet, script, module, content, and dictionary links for this executable.
     */
    public function lookupLinkInstructions(): LinkInstructionCollection;
}

