<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Exception;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * TagNotSupportedExceptionTest
 *
 * @see TagNotSupportedException
 *
 * @internal
 *
 * @todo auto-generated
 */
final class TagNotSupportedExceptionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(TagNotSupportedException::class), 'Failed to load class ' . TagNotSupportedException::class . '.');
    }
}