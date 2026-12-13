<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * SwitchToCliResultBuilderTest
 *
 * @see SwitchToCliResultBuilder
 *
 * @todo auto-generated
 */
final class SwitchToCliResultBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(SwitchToCliResultBuilder::class), "Failed to load class 'Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\SwitchToCliResultBuilder'!");
    }
}