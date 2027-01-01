<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Result;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ReferencedResultTest
 *
 * @see ReferencedResult
 *
 * @internal
 *
 * @todo auto-generated
 */
final class ReferencedResultTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ReferencedResult::class), 'Failed to load class ' . ReferencedResult::class . '.');
    }
}