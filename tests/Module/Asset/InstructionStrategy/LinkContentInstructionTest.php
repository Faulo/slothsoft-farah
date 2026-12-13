<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\InstructionStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * LinkContentInstructionTest
 *
 * @see LinkContentInstruction
 *
 * @todo auto-generated
 */
final class LinkContentInstructionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(LinkContentInstruction::class), "Failed to load class 'Slothsoft\Farah\Module\Asset\InstructionStrategy\LinkContentInstruction'!");
    }
}