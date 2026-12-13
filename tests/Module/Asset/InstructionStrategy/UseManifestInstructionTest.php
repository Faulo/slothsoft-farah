<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\InstructionStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * UseManifestInstructionTest
 *
 * @see UseManifestInstruction
 *
 * @internal
 *
 * @todo auto-generated
 */
final class UseManifestInstructionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(UseManifestInstruction::class), 'Failed to load class ' . UseManifestInstruction::class . '.');
    }
}