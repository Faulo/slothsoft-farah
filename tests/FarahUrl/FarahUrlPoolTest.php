<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\FarahUrl;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * FarahUrlPoolTest
 *
 * @see FarahUrlPool
 *
 * @internal
 *
 * @todo auto-generated
 */
final class FarahUrlPoolTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FarahUrlPool::class), 'Failed to load class ' . FarahUrlPool::class . '.');
    }
}