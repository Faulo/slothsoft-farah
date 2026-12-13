<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Exception;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * MalformedDocumentExceptionTest
 *
 * @see MalformedDocumentException
 *
 * @internal
 *
 * @todo auto-generated
 */
final class MalformedDocumentExceptionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(MalformedDocumentException::class), 'Failed to load class ' . MalformedDocumentException::class . '.');
    }
}