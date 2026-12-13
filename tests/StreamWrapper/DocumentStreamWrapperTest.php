<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\StreamWrapper;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * DocumentStreamWrapperTest
 *
 * @see DocumentStreamWrapper
 *
 * @todo auto-generated
 */
final class DocumentStreamWrapperTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(DocumentStreamWrapper::class), "Failed to load class 'Slothsoft\Farah\StreamWrapper\DocumentStreamWrapper'!");
    }
}