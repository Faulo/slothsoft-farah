<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Http;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * CodingInterfaceTest
 *
 * @see CodingInterface
 *
 * @internal
 *
 * @todo auto-generated
 */
final class CodingInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(CodingInterface::class), 'Failed to load interface ' . CodingInterface::class . '.');
    }
}