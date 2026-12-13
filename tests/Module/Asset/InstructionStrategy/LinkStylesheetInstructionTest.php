<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\InstructionStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * LinkStylesheetInstructionTest
 *
 * @see LinkStylesheetInstruction
 *
 * @todo auto-generated
 */
final class LinkStylesheetInstructionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(LinkStylesheetInstruction::class), "Failed to load class 'Slothsoft\Farah\Module\Asset\InstructionStrategy\LinkStylesheetInstruction'!");
    }
}