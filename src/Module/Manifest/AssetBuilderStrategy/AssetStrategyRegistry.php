<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Manifest\AssetBuilderStrategy;

use Slothsoft\Farah\Configuration\ConfigurationInjector;
use TypeError;

/**
 * Shares strategy instances across assets of one default asset builder.
 *
 * @internal
 */
final class AssetStrategyRegistry {
    /** @var array<string, object> */
    private array $services = [];
    
    /**
     * @template T of object
     * @param class-string<T> $expectedType
     * @return T
     */
    public function get(string $className, string $expectedType): object {
        $service = $this->services[$className] ?? null;
        if ($service instanceof $expectedType) {
            return $service;
        }
        if (! is_a($className, $expectedType, true)) {
            throw new TypeError(sprintf('Asset strategy "%s" must implement %s.', $className, $expectedType));
        }
        return $this->services[$className] = ConfigurationInjector::create($className);
    }
}
