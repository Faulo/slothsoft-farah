<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ParameterFilterStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * FromFilesystemParameterFilterTest
 *
 * @see FromFilesystemParameterFilter
 *
 * @todo auto-generated
 */
final class FromFilesystemParameterFilterTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FromFilesystemParameterFilter::class), "Failed to load class 'Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\FromFilesystemParameterFilter'!");
    }
}