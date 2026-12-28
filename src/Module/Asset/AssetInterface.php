<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset;

use Slothsoft\Core\XML\LeanElement;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\FarahUrl\FarahUrlPath;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Executable\ExecutableInterface;
use Slothsoft\Farah\Module\Manifest\ManifestInterface;
use SplFileInfo;

/**
 * Represents a manifest asset and resolves its children and executable variants.
 *
 * @author Daniel Schulz
 */
interface AssetInterface {
    
    /**
     * Return the Farah URL identifying this asset without supplied arguments or stream.
     */
    public function __toString(): string;
    
    /**
     * Return the manifest that owns this asset.
     */
    public function getManifest(): ManifestInterface;
    
    /**
     * Return the manifest element describing this asset.
     */
    public function getManifestElement(): LeanElement;
    
    /**
     * Resolve a named child element for manifest asset construction.
     */
    public function getChildManifestElement(string $name): LeanElement;
    
    /**
     * Yield child assets, including assets expanded from import instructions.
     *
     * @return iterable<AssetInterface>
     */
    public function getAssetChildren(): iterable;
    
    /**
     * Resolve a descendant using a path relative to this asset.
     */
    public function traverseTo(string $path): AssetInterface;
    
    /**
     * Return a cache-file handle scoped to this asset, arguments, and stream.
     */
    public function createCacheFile(string $fileName, FarahUrlArguments|string|null $args = null, FarahUrlStreamIdentifier|string|null $fragment = null): SplFileInfo;
    
    /**
     * Return a persistent data-file handle scoped to this asset, arguments, and stream.
     */
    public function createDataFile(string $fileName, FarahUrlArguments|string|null $args = null, FarahUrlStreamIdentifier|string|null $fragment = null): SplFileInfo;
    
    /**
     * Build the asset URL with the supplied arguments and stream identifier.
     */
    public function createUrl(FarahUrlArguments|string|null $args = null, FarahUrlStreamIdentifier|string|null $fragment = null): FarahUrl;
    
    /**
     * Return the immediate reference for this selection, or null for a local representation.
     */
    public function resolveReference(FarahUrlArguments|string|null $args = null, FarahUrlStreamIdentifier|string|null $fragment = null): ?FarahUrl;
    
    /**
     * Build the asset URL with the supplied components and follow manifest references.
     */
    public function createRealUrl(FarahUrlArguments|string|null $args = null, FarahUrlStreamIdentifier|string|null $fragment = null): FarahUrl;
    
    /**
     * Return the asset path relative to its owning module.
     */
    public function getUrlPath(): FarahUrlPath;
    
    /**
     * Return a filesystem handle for this asset, which need not exist on disk.
     */
    public function getFileInfo(): SplFileInfo;
    
    /**
     * Sanitize arguments, using manifest parameters as defaults, and reuse or build the matching executable.
     */
    public function lookupExecutable(?FarahUrlArguments $args = null): ExecutableInterface;
    
    /**
     * Report whether this asset imports the referenced asset itself.
     */
    public function isImportSelfInstruction(): bool;
    
    /**
     * Report whether this asset imports the children of a referenced asset.
     */
    public function isImportChildrenInstruction(): bool;
    
    /**
     * Report whether this asset supplies manifest data for result construction.
     */
    public function isUseManifestInstruction(): bool;
    
    /**
     * Report whether this asset selects a transformation template for result construction.
     */
    public function isUseTemplateInstruction(): bool;
    
    /**
     * Report whether this asset supplies document data for result construction.
     */
    public function isUseDocumentInstruction(): bool;
    
    /**
     * Report whether this asset links a stylesheet asset.
     */
    public function isLinkStylesheetInstruction(): bool;
    
    /**
     * Report whether this asset links a script asset.
     */
    public function isLinkScriptInstruction(): bool;
    
    /**
     * Report whether this asset links a JavaScript module asset.
     */
    public function isLinkModuleInstruction(): bool;
    
    /**
     * Report whether this asset embeds a content asset.
     */
    public function isLinkContentInstruction(): bool;
    
    /**
     * Report whether this asset links a translation dictionary.
     */
    public function isLinkDictionaryInstruction(): bool;
    
    /**
     * Report whether this asset supplies parameter defaults.
     */
    public function isParameterSupplierInstruction(): bool;
    
    /**
     * Fill missing child metadata using this asset's manifest element as the parent.
     */
    public function normalizeManifestElement(LeanElement $child): void;
    
    /**
     * Yield the parameter values supplied by this asset's parameter supplier.
     *
     * @return iterable<array-key, mixed>
     */
    public function getSuppliedParameters(): iterable;
}

