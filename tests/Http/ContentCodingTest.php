<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Http;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ContentCodingTest
 *
 * @see ContentCoding
 *
 * @todo auto-generated
 */
final class ContentCodingTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ContentCoding::class), "Failed to load class 'Slothsoft\Farah\Http\ContentCoding'!");
    }
}