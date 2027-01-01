<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * SitemapSourceSanitizerTest
 *
 * @see SitemapSourceSanitizer
 *
 * @internal
 *
 * @todo auto-generated
 */
final class SitemapSourceSanitizerTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(SitemapSourceSanitizer::class), 'Failed to load class ' . SitemapSourceSanitizer::class . '.');
    }
}