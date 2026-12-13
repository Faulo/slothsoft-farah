<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\InstructionStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ParameterSupplierInstructionTest
 *
 * @see ParameterSupplierInstruction
 *
 * @todo auto-generated
 */
final class ParameterSupplierInstructionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ParameterSupplierInstruction::class), "Failed to load class 'Slothsoft\Farah\Module\Asset\InstructionStrategy\ParameterSupplierInstruction'!");
    }
}