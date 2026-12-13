<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Result\StreamBuilderStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * StreamBuilderStrategyInterfaceTest
 *
 * @see StreamBuilderStrategyInterface
 *
 * @todo auto-generated
 */
final class StreamBuilderStrategyInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(StreamBuilderStrategyInterface::class), "Failed to load interface 'Slothsoft\Farah\Module\Result\StreamBuilderStrategy\StreamBuilderStrategyInterface'!");
    }
}