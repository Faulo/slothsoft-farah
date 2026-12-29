<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\PathResolverStrategy;

use Slothsoft\Farah\Module\Asset\AssetInterface;

/**
 * Path resolver strategy for null manifest asset paths.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 */
final readonly class NullPathResolver implements PathResolverStrategyInterface {
    use ResolvePathFromManifestTrait;
    
    /**
     * @return iterable<string>
     */
    public function loadChildren(AssetInterface $context): iterable {
        return [];
    }
}

