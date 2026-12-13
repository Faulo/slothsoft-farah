<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\DOMWriter;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * FileInfoDOMWriterTest
 *
 * @see FileInfoDOMWriter
 *
 * @todo auto-generated
 */
final class FileInfoDOMWriterTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FileInfoDOMWriter::class), "Failed to load class 'Slothsoft\Farah\Module\DOMWriter\FileInfoDOMWriter'!");
    }
}