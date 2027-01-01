<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ReferenceResolverStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * TransformationReferenceResolverTest
 *
 * @see TransformationReferenceResolver
 *
 * @internal
 *
 * @todo auto-generated
 */
final class TransformationReferenceResolverTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(TransformationReferenceResolver::class), 'Failed to load class ' . TransformationReferenceResolver::class . '.');
    }
}