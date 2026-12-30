<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Configuration;

use Attribute;

/** Inject a module setting into an asset strategy constructor. */
#[Attribute(Attribute::TARGET_PARAMETER)]
final readonly class InjectConfig {
    public function __construct(public string $path) {
    }
}
