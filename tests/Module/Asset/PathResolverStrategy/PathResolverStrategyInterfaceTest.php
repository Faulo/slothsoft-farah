<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\PathResolverStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * PathResolverStrategyInterfaceTest
 *
 * @see PathResolverStrategyInterface
 *
 * @todo auto-generated
 */
final class PathResolverStrategyInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(PathResolverStrategyInterface::class), "Failed to load interface 'Slothsoft\Farah\Module\Asset\PathResolverStrategy\PathResolverStrategyInterface'!");
    }
}