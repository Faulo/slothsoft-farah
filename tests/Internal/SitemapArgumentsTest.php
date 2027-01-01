<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * SitemapArgumentsTest
 *
 * @see SitemapArguments
 *
 * @internal
 *
 * @todo auto-generated
 */
final class SitemapArgumentsTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(SitemapArguments::class), 'Failed to load class ' . SitemapArguments::class . '.');
    }
}