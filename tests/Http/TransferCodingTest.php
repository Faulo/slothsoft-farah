<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Http;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * TransferCodingTest
 *
 * @see TransferCoding
 *
 * @todo auto-generated
 */
final class TransferCodingTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(TransferCoding::class), "Failed to load class 'Slothsoft\Farah\Http\TransferCoding'!");
    }
}