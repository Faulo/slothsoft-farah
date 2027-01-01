<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * SitemapSchemeSanitizerTest
 *
 * @see SitemapSchemeSanitizer
 *
 * @internal
 *
 * @todo auto-generated
 */
final class SitemapSchemeSanitizerTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(SitemapSchemeSanitizer::class), 'Failed to load class ' . SitemapSchemeSanitizer::class . '.');
    }
}