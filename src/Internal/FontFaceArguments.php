<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Asset\AssetArgumentsInterface;

/**
 * Typed parameters for the bundled font-face generator.
 *
 * @internal
 */
final readonly class FontFaceArguments implements AssetArgumentsInterface {
    public function __construct(public ?FarahUrl $assets) {
    }
}
