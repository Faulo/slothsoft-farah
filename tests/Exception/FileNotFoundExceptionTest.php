<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Exception;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * FileNotFoundExceptionTest
 *
 * @see FileNotFoundException
 *
 * @internal
 *
 * @todo auto-generated
 */
final class FileNotFoundExceptionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FileNotFoundException::class), 'Failed to load class ' . FileNotFoundException::class . '.');
    }
}