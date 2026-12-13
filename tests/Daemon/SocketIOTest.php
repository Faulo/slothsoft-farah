<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Daemon;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * SocketIOTest
 *
 * @see SocketIO
 *
 * @internal
 *
 * @todo auto-generated
 */
final class SocketIOTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(SocketIO::class), 'Failed to load class ' . SocketIO::class . '.');
    }
}