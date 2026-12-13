<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\InstructionStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ImportChildrenInstructionTest
 *
 * @see ImportChildrenInstruction
 *
 * @todo auto-generated
 */
final class ImportChildrenInstructionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ImportChildrenInstruction::class), "Failed to load class 'Slothsoft\Farah\Module\Asset\InstructionStrategy\ImportChildrenInstruction'!");
    }
}