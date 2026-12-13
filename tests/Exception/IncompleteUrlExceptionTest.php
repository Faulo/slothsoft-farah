<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Exception;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * IncompleteUrlExceptionTest
 *
 * @see IncompleteUrlException
 *
 * @internal
 *
 * @todo auto-generated
 */
final class IncompleteUrlExceptionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(IncompleteUrlException::class), 'Failed to load class ' . IncompleteUrlException::class . '.');
    }
}