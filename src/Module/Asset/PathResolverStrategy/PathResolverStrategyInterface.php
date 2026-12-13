<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\PathResolverStrategy;

use Slothsoft\Core\XML\LeanElement;
use Slothsoft\Farah\Module\Asset\AssetInterface;

/**
 * Enumerates and resolves the children of an asset.
 */
interface PathResolverStrategyInterface {
    
    /**
     * Yield child paths relative to the supplied asset.
     *
     * @return iterable<string>
     */
    public function loadChildren(AssetInterface $context): iterable;
    
    /**
     * Resolve a child name to its manifest element or report a missing asset path.
     */
    public function resolvePath(AssetInterface $context, string $name): LeanElement;
}

