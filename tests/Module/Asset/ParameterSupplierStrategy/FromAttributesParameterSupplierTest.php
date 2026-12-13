<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ParameterSupplierStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * FromAttributesParameterSupplierTest
 *
 * @see FromAttributesParameterSupplier
 *
 * @internal
 *
 * @todo auto-generated
 */
final class FromAttributesParameterSupplierTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FromAttributesParameterSupplier::class), 'Failed to load class ' . FromAttributesParameterSupplier::class . '.');
    }
}