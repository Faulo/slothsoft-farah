<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * AssetStrategiesTest
 *
 * @see AssetStrategies
 *
 * @internal
 *
 * @todo auto-generated
 */
final class AssetStrategiesTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(AssetStrategies::class), 'Failed to load class ' . AssetStrategies::class . '.');
    }
}