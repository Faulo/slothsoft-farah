<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Exception;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * HttpStatusExceptionTest
 *
 * @see HttpStatusException
 *
 * @todo auto-generated
 */
final class HttpStatusExceptionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(HttpStatusException::class), "Failed to load class 'Slothsoft\Farah\Exception\HttpStatusException'!");
    }
}