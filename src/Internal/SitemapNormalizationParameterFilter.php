<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\AbstractMapParameterFilter;

/**
 * Typed normalization inputs for the current-sitemap asset.
 *
 * @internal
 */
final class SitemapNormalizationParameterFilter extends AbstractMapParameterFilter {
    public const PARAM_SITEMAP = 'sitemap';
    
    public const PARAM_SCHEME = 'scheme';
    
    protected function createValueSanitizers(): array {
        return [
            self::PARAM_SITEMAP => new SitemapSourceSanitizer(),
            self::PARAM_SCHEME => new SitemapSchemeSanitizer()
        ];
    }
    
    public function bindArguments(array $sanitized): SitemapArguments {
        return new SitemapArguments($sanitized[self::PARAM_SITEMAP], $sanitized[self::PARAM_SCHEME]);
    }
}
