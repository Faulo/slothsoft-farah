<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\PathResolverStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * CatchAllPathResolverTest
 *
 * @see CatchAllPathResolver
 *
 * @todo auto-generated
 */
final class CatchAllPathResolverTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(CatchAllPathResolver::class), "Failed to load class 'Slothsoft\Farah\Module\Asset\PathResolverStrategy\CatchAllPathResolver'!");
    }
}