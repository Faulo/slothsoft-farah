<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Manifest\AssetBuilderStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * AssetBuilderStrategyInterfaceTest
 *
 * @see AssetBuilderStrategyInterface
 *
 * @internal
 *
 * @todo auto-generated
 */
final class AssetBuilderStrategyInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(AssetBuilderStrategyInterface::class), 'Failed to load interface ' . AssetBuilderStrategyInterface::class . '.');
    }
}