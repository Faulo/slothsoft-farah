<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ParameterFilterStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * DenyAllParameterFilterTest
 *
 * @see DenyAllParameterFilter
 *
 * @internal
 *
 * @todo auto-generated
 */
final class DenyAllParameterFilterTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(DenyAllParameterFilter::class), 'Failed to load class ' . DenyAllParameterFilter::class . '.');
    }
}