<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\InstructionStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * UseDocumentInstructionTest
 *
 * @see UseDocumentInstruction
 *
 * @todo auto-generated
 */
final class UseDocumentInstructionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(UseDocumentInstruction::class), "Failed to load class 'Slothsoft\Farah\Module\Asset\InstructionStrategy\UseDocumentInstruction'!");
    }
}