<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ParameterFilterStrategy;

use Slothsoft\Farah\Module\Asset\AssetArguments;
use Slothsoft\Farah\Module\Manifest\ManifestVocabulary;

/**
 * Parameter filter strategy that reads allowed parameters from manifest metadata.
 *
 * @author Daniel Schulz
 * @since 2025-07-05
 * @internal
 */
final readonly class FromManifestParameterFilter implements ParameterFilterStrategyInterface {
    
    public function isAllowedName(string $name): bool {
        return $name === ManifestVocabulary::PARAM_LOAD;
    }
    
    public function getValueSanitizers(): iterable {
        return [];
    }
    
    public function bindArguments(array $sanitized): AssetArguments {
        return new AssetArguments($sanitized);
    }
}

