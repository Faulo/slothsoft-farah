<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Exception;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * EmptySitemapExceptionTest
 *
 * @see EmptySitemapException
 *
 * @todo auto-generated
 */
final class EmptySitemapExceptionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(EmptySitemapException::class), "Failed to load class 'Slothsoft\Farah\Exception\EmptySitemapException'!");
    }
}