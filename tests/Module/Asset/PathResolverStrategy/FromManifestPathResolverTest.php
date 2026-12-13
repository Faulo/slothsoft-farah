<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\PathResolverStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * FromManifestPathResolverTest
 *
 * @see FromManifestPathResolver
 *
 * @internal
 *
 * @todo auto-generated
 */
final class FromManifestPathResolverTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FromManifestPathResolver::class), 'Failed to load class ' . FromManifestPathResolver::class . '.');
    }
}