<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * AssetContainerTest
 *
 * @see AssetContainer
 *
 * @todo auto-generated
 */
final class AssetContainerTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(AssetContainer::class), "Failed to load class 'Slothsoft\Farah\Module\Asset\AssetContainer'!");
    }
}