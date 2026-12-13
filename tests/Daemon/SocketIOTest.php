<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Daemon;

use PHPUnit\Framework\TestCase;

/**
 * SocketIOTest
 *
 * @see SocketIO
 * @todo auto-generated
 */
final class SocketIOTest extends TestCase {
    
    public function testClassExists(): void {
        $this->assertTrue(class_exists(SocketIO::class), 'Failed to load class ' . SocketIO::class . '.');
    }
}
