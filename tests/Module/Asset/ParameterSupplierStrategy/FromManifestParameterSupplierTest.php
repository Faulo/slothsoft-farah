<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ParameterSupplierStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * FromManifestParameterSupplierTest
 *
 * @see FromManifestParameterSupplier
 *
 * @todo auto-generated
 */
final class FromManifestParameterSupplierTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FromManifestParameterSupplier::class), "Failed to load class 'Slothsoft\Farah\Module\Asset\ParameterSupplierStrategy\FromManifestParameterSupplier'!");
    }
}