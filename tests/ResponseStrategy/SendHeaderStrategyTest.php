<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\ResponseStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * SendHeaderStrategyTest
 *
 * @see SendHeaderStrategy
 *
 * @internal
 *
 * @todo auto-generated
 */
final class SendHeaderStrategyTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(SendHeaderStrategy::class), 'Failed to load class ' . SendHeaderStrategy::class . '.');
    }
}