<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ResultBuilderStrategyInterfaceTest
 *
 * @see ResultBuilderStrategyInterface
 *
 * @todo auto-generated
 */
final class ResultBuilderStrategyInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(ResultBuilderStrategyInterface::class), "Failed to load interface 'Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\ResultBuilderStrategyInterface'!");
    }
}