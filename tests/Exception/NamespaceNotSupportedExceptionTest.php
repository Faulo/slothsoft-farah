<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Exception;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * NamespaceNotSupportedExceptionTest
 *
 * @see NamespaceNotSupportedException
 *
 * @internal
 *
 * @todo auto-generated
 */
final class NamespaceNotSupportedExceptionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(NamespaceNotSupportedException::class), 'Failed to load class ' . NamespaceNotSupportedException::class . '.');
    }
}