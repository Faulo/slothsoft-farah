<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Manifest;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ManifestStrategiesTest
 *
 * @see ManifestStrategies
 *
 * @todo auto-generated
 */
final class ManifestStrategiesTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ManifestStrategies::class), "Failed to load class 'Slothsoft\Farah\Module\Manifest\ManifestStrategies'!");
    }
}