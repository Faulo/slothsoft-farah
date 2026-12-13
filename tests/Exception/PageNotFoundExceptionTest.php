<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Exception;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * PageNotFoundExceptionTest
 *
 * @see PageNotFoundException
 *
 * @internal
 *
 * @todo auto-generated
 */
final class PageNotFoundExceptionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(PageNotFoundException::class), 'Failed to load class ' . PageNotFoundException::class . '.');
    }
}