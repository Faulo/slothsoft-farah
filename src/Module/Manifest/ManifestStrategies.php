<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Manifest;

use Slothsoft\Farah\Module\Manifest\AssetBuilderStrategy\AssetBuilderStrategyInterface;
use Slothsoft\Farah\Module\Manifest\TreeLoaderStrategy\TreeLoaderStrategyInterface;

/**
 * Strategy bundle used when loading a Farah manifest and building assets.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 */
final readonly class ManifestStrategies {
    
    public function __construct(public TreeLoaderStrategyInterface $treeLoader, public AssetBuilderStrategyInterface $assetBuilder) {
    }
}

