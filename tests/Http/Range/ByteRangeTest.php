<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Http\Range;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ByteRangeTest
 *
 * @see ByteRange
 *
 * @internal
 *
 * @todo auto-generated
 */
final class ByteRangeTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ByteRange::class), 'Failed to load class ' . ByteRange::class . '.');
    }
}