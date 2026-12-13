<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\InstructionStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * FromManifestInstructionTest
 *
 * @see FromManifestInstruction
 *
 * @todo auto-generated
 */
final class FromManifestInstructionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FromManifestInstruction::class), "Failed to load class 'Slothsoft\Farah\Module\Asset\InstructionStrategy\FromManifestInstruction'!");
    }
}