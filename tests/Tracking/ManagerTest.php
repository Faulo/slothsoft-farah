<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Tracking;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ManagerTest
 *
 * @see Manager
 *
 * @internal
 *
 * @todo auto-generated
 */
final class ManagerTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(Manager::class), 'Failed to load class ' . Manager::class . '.');
    }
}