<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\InstructionStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * NullInstructionTest
 *
 * @see NullInstruction
 *
 * @todo auto-generated
 */
final class NullInstructionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(NullInstruction::class), "Failed to load class 'Slothsoft\Farah\Module\Asset\InstructionStrategy\NullInstruction'!");
    }
}