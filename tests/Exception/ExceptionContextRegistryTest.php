<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Exception;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ExceptionContextRegistryTest
 *
 * @see ExceptionContextRegistry
 *
 * @internal
 *
 * @todo auto-generated
 */
final class ExceptionContextRegistryTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ExceptionContextRegistry::class), 'Failed to load class ' . ExceptionContextRegistry::class . '.');
    }
}