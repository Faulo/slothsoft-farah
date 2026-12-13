<?php
declare(strict_types = 1);

namespace Slothsoft\Farah;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * HTTPEventTest
 *
 * @see HTTPEvent
 *
 * @internal
 *
 * @todo auto-generated
 */
final class HTTPEventTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(HTTPEvent::class), 'Failed to load class ' . HTTPEvent::class . '.');
    }
}