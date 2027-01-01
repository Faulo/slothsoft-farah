<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Manifest\AssetBuilderStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * AssetStrategyRegistryTest
 *
 * @see AssetStrategyRegistry
 *
 * @internal
 *
 * @todo auto-generated
 */
final class AssetStrategyRegistryTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(AssetStrategyRegistry::class), 'Failed to load class ' . AssetStrategyRegistry::class . '.');
    }
}