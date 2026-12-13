<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Manifest;

use Slothsoft\Core\XML\LeanElement;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\FarahUrl\FarahUrlPath;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use SplFileInfo;

/**
 * Resolves a module manifest into assets and module-scoped file paths.
 */
interface ManifestInterface {
    
    /**
     * Return the module authority in vendor@module form.
     */
    public function getId(): string;
    
    /**
     * Build a Farah URL using this module's authority and the supplied components.
     */
    public function createUrl(FarahUrlPath|string|null $path = null, FarahUrlArguments|string|null $args = null, FarahUrlStreamIdentifier|string|null $fragment = null): FarahUrl;
    
    /**
     * Resolve the asset at the supplied module-relative path.
     */
    public function lookupAsset(FarahUrlPath|string $path): AssetInterface;
    
    /**
     * Discard cached assets and their executable and result state.
     */
    public function clearCachedAssets(): void;
    
    /**
     * Return a filesystem handle relative to the manifest asset directory.
     */
    public function createManifestFile(string $fileName): SplFileInfo;
    
    /**
     * Return a cache-file handle scoped by module, asset path, arguments, and stream.
     */
    public function createCacheFile(string $fileName, FarahUrlPath|string|null $path = null, FarahUrlArguments|string|null $args = null, FarahUrlStreamIdentifier|string|null $fragment = null): SplFileInfo;
    
    /**
     * Return a persistent data-file handle scoped by module, asset path, arguments, and stream.
     */
    public function createDataFile(string $fileName, FarahUrlPath|string|null $path = null, FarahUrlArguments|string|null $args = null, FarahUrlStreamIdentifier|string|null $fragment = null): SplFileInfo;
    
    /**
     * Fill missing child metadata using the parent element and asset builder.
     */
    public function normalizeManifestElement(LeanElement $parent, LeanElement $child): void;
    
    /**
     * Normalize the root and every descendant using the asset builder.
     */
    public function normalizeManifestTree(LeanElement $root): void;
}

