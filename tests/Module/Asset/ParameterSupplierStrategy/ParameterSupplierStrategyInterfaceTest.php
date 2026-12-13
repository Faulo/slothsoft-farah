<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ParameterSupplierStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ParameterSupplierStrategyInterfaceTest
 *
 * @see ParameterSupplierStrategyInterface
 *
 * @todo auto-generated
 */
final class ParameterSupplierStrategyInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(ParameterSupplierStrategyInterface::class), "Failed to load interface 'Slothsoft\Farah\Module\Asset\ParameterSupplierStrategy\ParameterSupplierStrategyInterface'!");
    }
}