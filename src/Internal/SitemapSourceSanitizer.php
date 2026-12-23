<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use Slothsoft\Core\IO\Sanitizer\SanitizerInterface;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Kernel;
use Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\Sanitizer\NullableFarahUrlSanitizer;

/**
 * Resolves the configured sitemap URL before executable identity is computed.
 *
 * @internal
 */
final readonly class SitemapSourceSanitizer implements SanitizerInterface {
    private NullableFarahUrlSanitizer $urlSanitizer;
    
    public function __construct() {
        $this->urlSanitizer = new NullableFarahUrlSanitizer();
    }
    
    public function apply(mixed $value): ?FarahUrl {
        return ($value === '' ? null : $this->urlSanitizer->apply($value)) ?? $this->getDefault();
    }
    
    public function getDefault(): ?FarahUrl {
        return Kernel::hasCurrentSitemap() ? Kernel::getCurrentSitemap() : null;
    }
}
