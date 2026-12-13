<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Manifest\AssetBuilderStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * DefaultAssetBuilderTest
 *
 * @see DefaultAssetBuilder
 *
 * @internal
 *
 * @todo auto-generated
 */
final class DefaultAssetBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(DefaultAssetBuilder::class), 'Failed to load class ' . DefaultAssetBuilder::class . '.');
    }
}