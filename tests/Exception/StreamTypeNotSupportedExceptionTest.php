<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Exception;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * StreamTypeNotSupportedExceptionTest
 *
 * @see StreamTypeNotSupportedException
 *
 * @internal
 *
 * @todo auto-generated
 */
final class StreamTypeNotSupportedExceptionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(StreamTypeNotSupportedException::class), 'Failed to load class ' . StreamTypeNotSupportedException::class . '.');
    }
}