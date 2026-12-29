<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ParameterFilterStrategy;

use Slothsoft\Farah\Module\Asset\AssetArguments;
/**
 * Parameter filter strategy for deny all asset parameters.
 *
 * @author Daniel Schulz
 * @since 2018-02-21
 */
final readonly class DenyAllParameterFilter implements ParameterFilterStrategyInterface {
    
    public function isAllowedName(string $name): bool {
        return false;
    }
    
    public function getValueSanitizers(): iterable {
        return [];
    }
    
    public function bindArguments(array $sanitized): AssetArguments {
        return new AssetArguments($sanitized);
    }
}

