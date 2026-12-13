<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\ResponseStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * SendHeaderAndBodyStrategyTest
 *
 * @see SendHeaderAndBodyStrategy
 *
 * @todo auto-generated
 */
final class SendHeaderAndBodyStrategyTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(SendHeaderAndBodyStrategy::class), "Failed to load class 'Slothsoft\Farah\ResponseStrategy\SendHeaderAndBodyStrategy'!");
    }
}