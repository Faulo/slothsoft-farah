<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\InstructionStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * LinkDictionaryInstructionTest
 *
 * @see LinkDictionaryInstruction
 *
 * @todo auto-generated
 */
final class LinkDictionaryInstructionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(LinkDictionaryInstruction::class), "Failed to load class 'Slothsoft\Farah\Module\Asset\InstructionStrategy\LinkDictionaryInstruction'!");
    }
}