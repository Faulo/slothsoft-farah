<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\DOMWriter;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * DOMDocumentDOMWriterTest
 *
 * @see DOMDocumentDOMWriter
 *
 * @internal
 *
 * @todo auto-generated
 */
final class DOMDocumentDOMWriterTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(DOMDocumentDOMWriter::class), 'Failed to load class ' . DOMDocumentDOMWriter::class . '.');
    }
}