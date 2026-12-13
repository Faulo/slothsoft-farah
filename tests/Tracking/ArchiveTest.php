<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Tracking;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ArchiveTest
 *
 * @see Archive
 *
 * @todo auto-generated
 */
final class ArchiveTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(Archive::class), "Failed to load class 'Slothsoft\Farah\Tracking\Archive'!");
    }
}