<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * AssetInterfaceTest
 *
 * @see AssetInterface
 *
 * @internal
 *
 * @todo auto-generated
 */
final class AssetInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(AssetInterface::class), 'Failed to load interface ' . AssetInterface::class . '.');
    }
}