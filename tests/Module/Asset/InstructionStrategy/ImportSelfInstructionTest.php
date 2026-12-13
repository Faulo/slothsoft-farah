<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\InstructionStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ImportSelfInstructionTest
 *
 * @see ImportSelfInstruction
 *
 * @todo auto-generated
 */
final class ImportSelfInstructionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ImportSelfInstruction::class), "Failed to load class 'Slothsoft\Farah\Module\Asset\InstructionStrategy\ImportSelfInstruction'!");
    }
}