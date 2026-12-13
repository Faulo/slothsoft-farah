<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Manifest\TreeLoaderStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * TreeLoaderStrategyInterfaceTest
 *
 * @see TreeLoaderStrategyInterface
 *
 * @todo auto-generated
 */
final class TreeLoaderStrategyInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(TreeLoaderStrategyInterface::class), "Failed to load interface 'Slothsoft\Farah\Module\Manifest\TreeLoaderStrategy\TreeLoaderStrategyInterface'!");
    }
}