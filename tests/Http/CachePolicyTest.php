<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Http;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * CachePolicyTest
 *
 * @see CachePolicy
 *
 * @internal
 *
 * @todo auto-generated
 */
final class CachePolicyTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(CachePolicy::class), 'Failed to load class ' . CachePolicy::class . '.');
    }
}