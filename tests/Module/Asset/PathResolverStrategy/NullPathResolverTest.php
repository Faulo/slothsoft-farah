<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\PathResolverStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * NullPathResolverTest
 *
 * @see NullPathResolver
 *
 * @internal
 *
 * @todo auto-generated
 */
final class NullPathResolverTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(NullPathResolver::class), 'Failed to load class ' . NullPathResolver::class . '.');
    }
}