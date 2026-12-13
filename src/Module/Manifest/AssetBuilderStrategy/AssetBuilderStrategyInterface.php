<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Manifest\AssetBuilderStrategy;

use Slothsoft\Core\XML\LeanElement;
use Slothsoft\Farah\Module\Asset\AssetStrategies;
use Slothsoft\Farah\Module\Manifest\ManifestInterface;

/**
 * Normalizes manifest elements and selects their asset strategies.
 */
interface AssetBuilderStrategyInterface {
    
    /**
     * Fill missing element metadata, inheriting from the parent when supplied.
     */
    public function normalizeElement(LeanElement $element, ?LeanElement $parent = null): void;
    
    /**
     * Build the strategy bundle used to resolve and execute the element.
     */
    public function buildAssetStrategies(ManifestInterface $ownerManifest, LeanElement $element): AssetStrategies;
}

