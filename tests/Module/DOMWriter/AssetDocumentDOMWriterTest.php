<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\DOMWriter;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * AssetDocumentDOMWriterTest
 *
 * @see AssetDocumentDOMWriter
 *
 * @internal
 *
 * @todo auto-generated
 */
final class AssetDocumentDOMWriterTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(AssetDocumentDOMWriter::class), 'Failed to load class ' . AssetDocumentDOMWriter::class . '.');
    }
}