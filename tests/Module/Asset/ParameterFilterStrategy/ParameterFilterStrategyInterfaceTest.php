<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ParameterFilterStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ParameterFilterStrategyInterfaceTest
 *
 * @see ParameterFilterStrategyInterface
 *
 * @todo auto-generated
 */
final class ParameterFilterStrategyInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(ParameterFilterStrategyInterface::class), "Failed to load interface 'Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\ParameterFilterStrategyInterface'!");
    }
}