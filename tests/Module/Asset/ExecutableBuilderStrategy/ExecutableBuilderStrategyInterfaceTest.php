<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ExecutableBuilderStrategyInterfaceTest
 *
 * @see ExecutableBuilderStrategyInterface
 *
 * @todo auto-generated
 */
final class ExecutableBuilderStrategyInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(ExecutableBuilderStrategyInterface::class), "Failed to load interface 'Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy\ExecutableBuilderStrategyInterface'!");
    }
}