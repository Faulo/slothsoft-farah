<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ChunkWriterResultBuilderTest
 *
 * @see ChunkWriterResultBuilder
 *
 * @todo auto-generated
 */
final class ChunkWriterResultBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ChunkWriterResultBuilder::class), "Failed to load class 'Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\ChunkWriterResultBuilder'!");
    }
}