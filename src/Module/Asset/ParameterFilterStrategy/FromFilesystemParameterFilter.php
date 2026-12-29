<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ParameterFilterStrategy;

use Slothsoft\Farah\Module\Asset\AssetArguments;
use Slothsoft\Farah\Module\Manifest\ManifestVocabulary;

/**
 * Parameter filter strategy that restricts parameters for file-backed assets.
 *
 * @author Daniel Schulz
 * @since 2018-02-21
 * @internal
 */
final readonly class FromFilesystemParameterFilter implements ParameterFilterStrategyInterface {
    
    public function isAllowedName(string $name): bool {
        return $name === ManifestVocabulary::PARAM_INCLUDES;
    }
    
    public function getValueSanitizers(): iterable {
        return [];
    }
    
    public function bindArguments(array $sanitized): AssetArguments {
        return new AssetArguments($sanitized);
    }
}

