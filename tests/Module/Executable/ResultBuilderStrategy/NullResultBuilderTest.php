<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * NullResultBuilderTest
 *
 * @see NullResultBuilder
 *
 * @internal
 *
 * @todo auto-generated
 */
final class NullResultBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(NullResultBuilder::class), 'Failed to load class ' . NullResultBuilder::class . '.');
    }
}