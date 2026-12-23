<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Asset\AssetArgumentsInterface;

/**
 * Resolved inputs for sitemap normalization; null selects the localhost fallback.
 *
 * @internal
 */
final readonly class SitemapArguments implements AssetArgumentsInterface {
    public function __construct(public ?FarahUrl $sitemap, public string $scheme) {
    }
}
