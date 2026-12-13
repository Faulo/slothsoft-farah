<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Tracking;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * LogTableTest
 *
 * @see LogTable
 *
 * @internal
 *
 * @todo auto-generated
 */
final class LogTableTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(LogTable::class), 'Failed to load class ' . LogTable::class . '.');
    }
}