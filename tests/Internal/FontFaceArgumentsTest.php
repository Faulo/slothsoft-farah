<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * FontFaceArgumentsTest
 *
 * @see FontFaceArguments
 *
 * @internal
 *
 * @todo auto-generated
 */
final class FontFaceArgumentsTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FontFaceArguments::class), 'Failed to load class ' . FontFaceArguments::class . '.');
    }
}