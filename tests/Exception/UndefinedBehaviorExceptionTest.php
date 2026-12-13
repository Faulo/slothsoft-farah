<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Exception;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * UndefinedBehaviorExceptionTest
 *
 * @see UndefinedBehaviorException
 *
 * @internal
 *
 * @todo auto-generated
 */
final class UndefinedBehaviorExceptionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(UndefinedBehaviorException::class), 'Failed to load class ' . UndefinedBehaviorException::class . '.');
    }
}