<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Exception;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ResultTypeNotSupportedExceptionTest
 *
 * @see ResultTypeNotSupportedException
 *
 * @internal
 *
 * @todo auto-generated
 */
final class ResultTypeNotSupportedExceptionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ResultTypeNotSupportedException::class), 'Failed to load class ' . ResultTypeNotSupportedException::class . '.');
    }
}