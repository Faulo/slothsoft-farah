<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ManifestElementBuilderTest
 *
 * @see ManifestElementBuilder
 *
 * @todo auto-generated
 */
final class ManifestElementBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ManifestElementBuilder::class), "Failed to load class 'Slothsoft\Farah\Module\Asset\ManifestElementBuilder'!");
    }
}