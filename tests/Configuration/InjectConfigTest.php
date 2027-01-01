<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Configuration;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * InjectConfigTest
 *
 * @see InjectConfig
 *
 * @internal
 *
 * @todo auto-generated
 */
final class InjectConfigTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(InjectConfig::class), 'Failed to load class ' . InjectConfig::class . '.');
    }
}