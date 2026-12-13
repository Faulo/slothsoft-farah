<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ParameterSupplierStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * NullParameterSupplierTest
 *
 * @see NullParameterSupplier
 *
 * @todo auto-generated
 */
final class NullParameterSupplierTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(NullParameterSupplier::class), "Failed to load class 'Slothsoft\Farah\Module\Asset\ParameterSupplierStrategy\NullParameterSupplier'!");
    }
}