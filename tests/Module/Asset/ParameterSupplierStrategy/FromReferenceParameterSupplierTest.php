<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ParameterSupplierStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * FromReferenceParameterSupplierTest
 *
 * @see FromReferenceParameterSupplier
 *
 * @todo auto-generated
 */
final class FromReferenceParameterSupplierTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FromReferenceParameterSupplier::class), "Failed to load class 'Slothsoft\Farah\Module\Asset\ParameterSupplierStrategy\FromReferenceParameterSupplier'!");
    }
}