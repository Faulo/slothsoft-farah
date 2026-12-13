<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\PathResolverStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ResolvePathFromManifestTraitTest
 *
 * @see ResolvePathFromManifestTrait
 *
 * @todo auto-generated
 */
final class ResolvePathFromManifestTraitTest extends TestCase {
    
    #[Test]
    public function testTraitExists(): void {
        $this->assertTrue(trait_exists(ResolvePathFromManifestTrait::class), "Failed to load trait 'Slothsoft\Farah\Module\Asset\PathResolverStrategy\ResolvePathFromManifestTrait'!");
    }
}