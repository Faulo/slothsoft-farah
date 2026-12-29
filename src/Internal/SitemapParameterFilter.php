<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use Slothsoft\Farah\Module\Asset\AssetArguments;
use Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\ParameterFilterStrategyInterface;
use Slothsoft\Farah\Module\Manifest\ManifestVocabulary;

/**
 * Allows the execution parameters used by the sitemap generator.
 *
 * @author Daniel Schulz
 * @since 2026-09-04
 * @internal
 */
final readonly class SitemapParameterFilter implements ParameterFilterStrategyInterface {
    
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
