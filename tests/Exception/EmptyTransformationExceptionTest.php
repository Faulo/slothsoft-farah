<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Exception;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * EmptyTransformationExceptionTest
 *
 * @see EmptyTransformationException
 *
 * @internal
 *
 * @todo auto-generated
 */
final class EmptyTransformationExceptionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(EmptyTransformationException::class), 'Failed to load class ' . EmptyTransformationException::class . '.');
    }
}