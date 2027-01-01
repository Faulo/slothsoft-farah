<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ReferenceResolverStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * NullReferenceResolverTest
 *
 * @see NullReferenceResolver
 *
 * @internal
 *
 * @todo auto-generated
 */
final class NullReferenceResolverTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(NullReferenceResolver::class), 'Failed to load class ' . NullReferenceResolver::class . '.');
    }
}