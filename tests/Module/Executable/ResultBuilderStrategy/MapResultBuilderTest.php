<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * MapResultBuilderTest
 *
 * @see MapResultBuilder
 *
 * @internal
 *
 * @todo auto-generated
 */
final class MapResultBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(MapResultBuilder::class), 'Failed to load class ' . MapResultBuilder::class . '.');
    }
}