<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Result\StreamBuilderStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * NullStreamBuilderTest
 *
 * @see NullStreamBuilder
 *
 * @internal
 *
 * @todo auto-generated
 */
final class NullStreamBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(NullStreamBuilder::class), 'Failed to load class ' . NullStreamBuilder::class . '.');
    }
}