<?php
declare(strict_types = 1);

namespace Slothsoft\Farah;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * HTTPCommandTest
 *
 * @see HTTPCommand
 *
 * @internal
 *
 * @todo auto-generated
 */
final class HTTPCommandTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(HTTPCommand::class), 'Failed to load class ' . HTTPCommand::class . '.');
    }
}