<?php
declare(strict_types = 1);

namespace Slothsoft\Farah;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * HTTPClosureTest
 *
 * @see HTTPClosure
 *
 * @internal
 *
 * @todo auto-generated
 */
final class HTTPClosureTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(HTTPClosure::class), 'Failed to load class ' . HTTPClosure::class . '.');
    }
}