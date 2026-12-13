<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Exception;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * StreamTimedOutExceptionTest
 *
 * @see StreamTimedOutException
 *
 * @internal
 *
 * @todo auto-generated
 */
final class StreamTimedOutExceptionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(StreamTimedOutException::class), 'Failed to load class ' . StreamTimedOutException::class . '.');
    }
}