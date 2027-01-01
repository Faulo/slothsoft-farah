<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ReferenceResolverStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * FromManifestReferenceResolverTest
 *
 * @see FromManifestReferenceResolver
 *
 * @internal
 *
 * @todo auto-generated
 */
final class FromManifestReferenceResolverTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FromManifestReferenceResolver::class), 'Failed to load class ' . FromManifestReferenceResolver::class . '.');
    }
}