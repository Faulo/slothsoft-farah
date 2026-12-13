<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Manifest\TreeLoaderStrategy;

use Slothsoft\Core\XML\LeanElement;
use Slothsoft\Farah\Module\Manifest\ManifestInterface;

/**
 * Loads the manifest element tree for a registered module.
 */
interface TreeLoaderStrategyInterface {
    
    /**
     * Load and return the root element of the manifest tree.
     */
    public function loadTree(ManifestInterface $context): LeanElement;
}

