<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\RequestStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * RequestStrategyInterfaceTest
 *
 * @see RequestStrategyInterface
 *
 * @internal
 *
 * @todo auto-generated
 */
final class RequestStrategyInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(RequestStrategyInterface::class), 'Failed to load interface ' . RequestStrategyInterface::class . '.');
    }
}