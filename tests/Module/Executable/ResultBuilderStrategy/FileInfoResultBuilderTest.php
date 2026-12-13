<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * FileInfoResultBuilderTest
 *
 * @see FileInfoResultBuilder
 *
 * @internal
 *
 * @todo auto-generated
 */
final class FileInfoResultBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FileInfoResultBuilder::class), 'Failed to load class ' . FileInfoResultBuilder::class . '.');
    }
}