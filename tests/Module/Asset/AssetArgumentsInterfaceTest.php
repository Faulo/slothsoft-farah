<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * AssetArgumentsInterfaceTest
 *
 * @see AssetArgumentsInterface
 *
 * @internal
 *
 * @todo auto-generated
 */
final class AssetArgumentsInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(AssetArgumentsInterface::class), 'Failed to load interface ' . AssetArgumentsInterface::class . '.');
    }
}