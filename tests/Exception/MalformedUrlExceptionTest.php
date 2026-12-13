<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Exception;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * MalformedUrlExceptionTest
 *
 * @see MalformedUrlException
 *
 * @internal
 *
 * @todo auto-generated
 */
final class MalformedUrlExceptionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(MalformedUrlException::class), 'Failed to load class ' . MalformedUrlException::class . '.');
    }
}