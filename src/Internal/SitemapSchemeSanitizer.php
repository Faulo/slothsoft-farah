<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use Slothsoft\Core\Configuration\ConfigurationRequiredException;
use Slothsoft\Core\IO\Sanitizer\SanitizerInterface;
use Slothsoft\Farah\Http\WebScheme;
use Slothsoft\Farah\Kernel;

/**
 * Resolves a supported web scheme, defaulting to the request scheme or HTTPS.
 *
 * @internal
 */
final readonly class SitemapSchemeSanitizer implements SanitizerInterface {
    public function apply(mixed $value): string {
        return is_string($value) && WebScheme::isSupported($value)
            ? WebScheme::normalize($value)
            : $this->getDefault();
    }
    
    public function getDefault(): string {
        try {
            $scheme = Kernel::getCurrentRequest()->getUri()->getScheme();
            if (WebScheme::isSupported($scheme)) {
                return WebScheme::normalize($scheme);
            }
        } catch (ConfigurationRequiredException) {
        }
        return WebScheme::HTTPS;
    }
}
