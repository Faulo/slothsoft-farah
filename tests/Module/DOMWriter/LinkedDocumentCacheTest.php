<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\DOMWriter;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * LinkedDocumentCacheTest
 *
 * @see LinkedDocumentCache
 *
 * @internal
 *
 * @todo auto-generated
 */
final class LinkedDocumentCacheTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(LinkedDocumentCache::class), 'Failed to load class ' . LinkedDocumentCache::class . '.');
    }
}