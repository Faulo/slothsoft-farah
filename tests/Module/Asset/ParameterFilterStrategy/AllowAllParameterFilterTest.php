<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ParameterFilterStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * AllowAllParameterFilterTest
 *
 * @see AllowAllParameterFilter
 *
 * @internal
 *
 * @todo auto-generated
 */
final class AllowAllParameterFilterTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(AllowAllParameterFilter::class), 'Failed to load class ' . AllowAllParameterFilter::class . '.');
    }
}