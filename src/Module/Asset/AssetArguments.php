<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset;

/** Read-only map of the values accepted by an asset parameter filter. */
final readonly class AssetArguments implements AssetArgumentsInterface {
    
    /** @param array<array-key, mixed> $values */
    public function __construct(private array $values) {
    }
    
    public function get(string $name, mixed $default = null): mixed {
        return $this->has($name) ? $this->values[$name] : $default;
    }
    
    public function has(string $name): bool {
        return array_key_exists($name, $this->values);
    }
}
