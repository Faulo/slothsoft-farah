<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * InstructionBuilderStrategyInterfaceTest
 *
 * @see InstructionBuilderStrategyInterface
 *
 * @todo auto-generated
 */
final class InstructionBuilderStrategyInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(InstructionBuilderStrategyInterface::class), "Failed to load interface 'Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\InstructionBuilderStrategyInterface'!");
    }
}