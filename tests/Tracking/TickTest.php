<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Tracking;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * TickTest
 *
 * @see Tick
 *
 * @internal
 *
 * @todo auto-generated
 */
final class TickTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(Tick::class), 'Failed to load class ' . Tick::class . '.');
    }
}