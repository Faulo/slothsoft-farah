<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\PathResolverStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * LoadChildrenFromManifestTraitTest
 *
 * @see LoadChildrenFromManifestTrait
 *
 * @todo auto-generated
 */
final class LoadChildrenFromManifestTraitTest extends TestCase {
    
    #[Test]
    public function testTraitExists(): void {
        $this->assertTrue(trait_exists(LoadChildrenFromManifestTrait::class), "Failed to load trait 'Slothsoft\Farah\Module\Asset\PathResolverStrategy\LoadChildrenFromManifestTrait'!");
    }
}