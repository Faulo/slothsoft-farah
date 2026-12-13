<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\DOMWriter;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * TranslationDOMWriterTest
 *
 * @see TranslationDOMWriter
 *
 * @todo auto-generated
 */
final class TranslationDOMWriterTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(TranslationDOMWriter::class), "Failed to load class 'Slothsoft\Farah\Module\DOMWriter\TranslationDOMWriter'!");
    }
}