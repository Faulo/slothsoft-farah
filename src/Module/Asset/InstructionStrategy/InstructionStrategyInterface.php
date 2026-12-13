<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\InstructionStrategy;

use Slothsoft\Farah\Module\Asset\AssetInterface;

/**
 * Classifies an asset as manifest import, use, link, or parameter instructions.
 */
interface InstructionStrategyInterface {
    
    /**
     * Report whether the asset imports the referenced asset itself.
     */
    public function isImportSelf(AssetInterface $context): bool;
    
    /**
     * Report whether the asset imports the children of a referenced asset.
     */
    public function isImportChildren(AssetInterface $context): bool;
    
    /**
     * Report whether the asset supplies manifest data for result construction.
     */
    public function isUseManifest(AssetInterface $context): bool;
    
    /**
     * Report whether the asset selects a transformation template for result construction.
     */
    public function isUseTemplate(AssetInterface $context): bool;
    
    /**
     * Report whether the asset supplies document data for result construction.
     */
    public function isUseDocument(AssetInterface $context): bool;
    
    /**
     * Report whether the asset links a stylesheet asset.
     */
    public function isLinkStylesheet(AssetInterface $context): bool;
    
    /**
     * Report whether the asset links a script asset.
     */
    public function isLinkScript(AssetInterface $context): bool;
    
    /**
     * Report whether the asset links a JavaScript module asset.
     */
    public function isLinkModule(AssetInterface $context): bool;
    
    /**
     * Report whether the asset embeds a content asset.
     */
    public function isLinkContent(AssetInterface $context): bool;
    
    /**
     * Report whether the asset links a translation dictionary.
     */
    public function isLinkDictionary(AssetInterface $context): bool;
    
    /**
     * Report whether the asset supplies parameter defaults.
     */
    public function isParameterSupplier(AssetInterface $context): bool;
}

