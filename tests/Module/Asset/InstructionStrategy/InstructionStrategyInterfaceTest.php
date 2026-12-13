<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\InstructionStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * InstructionStrategyInterfaceTest
 *
 * @see InstructionStrategyInterface
 *
 * @todo auto-generated
 */
final class InstructionStrategyInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(InstructionStrategyInterface::class), "Failed to load interface 'Slothsoft\Farah\Module\Asset\InstructionStrategy\InstructionStrategyInterface'!");
    }
}