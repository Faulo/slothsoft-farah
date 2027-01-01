<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ReferenceResolverStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ReferenceResolverStrategyInterfaceTest
 *
 * @see ReferenceResolverStrategyInterface
 *
 * @internal
 *
 * @todo auto-generated
 */
final class ReferenceResolverStrategyInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(ReferenceResolverStrategyInterface::class), 'Failed to load interface ' . ReferenceResolverStrategyInterface::class . '.');
    }
}