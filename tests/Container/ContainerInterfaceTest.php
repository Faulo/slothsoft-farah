<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Container;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ContainerInterfaceTest
 *
 * @see ContainerInterface
 *
 * @internal
 *
 * @todo auto-generated
 */
final class ContainerInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(ContainerInterface::class), 'Failed to load interface ' . ContainerInterface::class . '.');
    }
}