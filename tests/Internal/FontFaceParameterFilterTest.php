<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * FontFaceParameterFilterTest
 *
 * @see FontFaceParameterFilter
 *
 * @internal
 *
 * @todo auto-generated
 */
final class FontFaceParameterFilterTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FontFaceParameterFilter::class), 'Failed to load class ' . FontFaceParameterFilter::class . '.');
    }
}