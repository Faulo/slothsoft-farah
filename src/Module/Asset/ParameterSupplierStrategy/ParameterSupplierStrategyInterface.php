<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ParameterSupplierStrategy;

use Slothsoft\Farah\Module\Asset\AssetInterface;

/**
 * Supplies manifest-side parameter defaults for an asset.
 */
interface ParameterSupplierStrategyInterface {
    
    /**
     * Yield parameter names and values supplied by the asset context.
     *
     * @return iterable<array-key, mixed>
     */
    public function supplyParameters(AssetInterface $context): iterable;
}

