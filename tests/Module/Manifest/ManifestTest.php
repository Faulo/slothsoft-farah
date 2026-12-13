<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Manifest;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ManifestTest
 *
 * @see Manifest
 *
 * @todo auto-generated
 */
final class ManifestTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(Manifest::class), "Failed to load class 'Slothsoft\Farah\Module\Manifest\Manifest'!");
    }
}