<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ParameterFilterStrategy;

use Slothsoft\Farah\Module\Asset\AssetArguments;
/**
 * Parameter filter strategy for allow all asset parameters.
 *
 * @author Daniel Schulz
 * @since 2018-02-21
 */
final readonly class AllowAllParameterFilter implements ParameterFilterStrategyInterface {
    
    public function isAllowedName(string $name): bool {
        return true;
    }
    
    public function getValueSanitizers(): iterable {
        return [];
    }
    
    public function bindArguments(array $sanitized): AssetArguments {
        return new AssetArguments($sanitized);
    }
}

