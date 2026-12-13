<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\ResponseStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ResponseStrategyInterfaceTest
 *
 * @see ResponseStrategyInterface
 *
 * @todo auto-generated
 */
final class ResponseStrategyInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(ResponseStrategyInterface::class), "Failed to load interface 'Slothsoft\Farah\ResponseStrategy\ResponseStrategyInterface'!");
    }
}