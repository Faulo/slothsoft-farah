<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Security;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * BannedManagerTest
 *
 * @see BannedManager
 *
 * @internal
 *
 * @todo auto-generated
 */
final class BannedManagerTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(BannedManager::class), 'Failed to load class ' . BannedManager::class . '.');
    }
}