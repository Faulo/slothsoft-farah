<?php
declare(strict_types = 1);

namespace Slothsoft\Farah;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * CacheTest
 *
 * @see Cache
 *
 * @internal
 *
 * @todo auto-generated
 */
final class CacheTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(Cache::class), 'Failed to load class ' . Cache::class . '.');
    }
}