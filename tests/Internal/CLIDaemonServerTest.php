<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * CLIDaemonServerTest
 *
 * @see CLIDaemonServer
 *
 * @internal
 */
final class CLIDaemonServerTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(CLIDaemonServer::class), 'Failed to load class ' . CLIDaemonServer::class . '.');
    }
    
    #[Test]
    public function testServer(): void {
        $server = new CLIDaemonServer(0);
        foreach ($server->onMessage([
            PHP_BINARY,
            '--version'
        ]) as $type => $output) {
            $output = (string) $output;
            switch ($type) {
                case CLIDaemonServer::STDOUT:
                    $this->assertStringContainsString(PHP_VERSION, $output);
                    break;
                case CLIDaemonServer::STDERR:
                    $this->assertStringContainsString('php', $output);
                    $this->assertStringContainsString('--version', $output);
                    break;
            }
        }
    }
}
