<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\StreamWrapper;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * StringStreamWrapperTest
 *
 * @see StringStreamWrapper
 *
 * @todo auto-generated
 */
final class StringStreamWrapperTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(StringStreamWrapper::class), "Failed to load class 'Slothsoft\Farah\StreamWrapper\StringStreamWrapper'!");
    }
}