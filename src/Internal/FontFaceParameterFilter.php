<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\AbstractMapParameterFilter;
use Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\Sanitizer\NullableFarahUrlSanitizer;

/**
 * Parameter filter for the bundled font-face generator asset.
 *
 * @author Daniel Schulz
 * @since 2026-01-20
 * @internal
 */
final class FontFaceParameterFilter extends AbstractMapParameterFilter {
    
    public const PARAM_ASSETS = 'assets';
    
    protected function createValueSanitizers(): array {
        return [
            self::PARAM_ASSETS => new NullableFarahUrlSanitizer(baseUrl: FarahUrl::createFromReference('farah://slothsoft@farah/font-face-generator'))
        ];
    }
    
    public function bindArguments(array $sanitized): FontFaceArguments {
        return new FontFaceArguments($sanitized[self::PARAM_ASSETS]);
    }
}

