<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\LinkDecorator;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * DecoratedDOMWriterTest
 *
 * @see DecoratedDOMWriter
 *
 * @todo auto-generated
 */
final class DecoratedDOMWriterTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(DecoratedDOMWriter::class), "Failed to load class 'Slothsoft\Farah\LinkDecorator\DecoratedDOMWriter'!");
    }
}