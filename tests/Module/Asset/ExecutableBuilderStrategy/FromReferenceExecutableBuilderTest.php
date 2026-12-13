<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * FromReferenceExecutableBuilderTest
 *
 * @see FromReferenceExecutableBuilder
 *
 * @todo auto-generated
 */
final class FromReferenceExecutableBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FromReferenceExecutableBuilder::class), "Failed to load class 'Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy\FromReferenceExecutableBuilder'!");
    }
}