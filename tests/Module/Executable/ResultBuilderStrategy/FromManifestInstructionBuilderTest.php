<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * FromManifestInstructionBuilderTest
 *
 * @see FromManifestInstructionBuilder
 *
 * @internal
 *
 * @todo auto-generated
 */
final class FromManifestInstructionBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FromManifestInstructionBuilder::class), 'Failed to load class ' . FromManifestInstructionBuilder::class . '.');
    }
}