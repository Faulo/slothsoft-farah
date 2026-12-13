<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Exception;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * PageRedirectionExceptionTest
 *
 * @see PageRedirectionException
 *
 * @internal
 *
 * @todo auto-generated
 */
final class PageRedirectionExceptionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(PageRedirectionException::class), 'Failed to load class ' . PageRedirectionException::class . '.');
    }
}