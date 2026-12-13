<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * SitemapParameterFilterTest
 *
 * @see SitemapParameterFilter
 *
 * @internal
 *
 * @todo auto-generated
 */
final class SitemapParameterFilterTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(SitemapParameterFilter::class), 'Failed to load class ' . SitemapParameterFilter::class . '.');
    }
}