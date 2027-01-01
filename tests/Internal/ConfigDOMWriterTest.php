<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ConfigDOMWriterTest
 *
 * @see ConfigDOMWriter
 *
 * @internal
 *
 * @todo auto-generated
 */
final class ConfigDOMWriterTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ConfigDOMWriter::class), 'Failed to load class ' . ConfigDOMWriter::class . '.');
    }
}