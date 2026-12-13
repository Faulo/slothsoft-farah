<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\LinkDecorator;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * LinkDecoratorInterfaceTest
 *
 * @see LinkDecoratorInterface
 *
 * @todo auto-generated
 */
final class LinkDecoratorInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(LinkDecoratorInterface::class), "Failed to load interface 'Slothsoft\Farah\LinkDecorator\LinkDecoratorInterface'!");
    }
}