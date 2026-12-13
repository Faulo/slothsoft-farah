<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Http;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * StatusCodeTest
 *
 * @see StatusCode
 *
 * @todo auto-generated
 */
final class StatusCodeTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(StatusCode::class), "Failed to load class 'Slothsoft\Farah\Http\StatusCode'!");
    }
}