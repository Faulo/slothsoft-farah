<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Manifest;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ManifestContainerTest
 *
 * @see ManifestContainer
 *
 * @internal
 *
 * @todo auto-generated
 */
final class ManifestContainerTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ManifestContainer::class), 'Failed to load class ' . ManifestContainer::class . '.');
    }
}