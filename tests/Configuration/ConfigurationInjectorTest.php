<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Configuration;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ConfigurationInjectorTest
 *
 * @see ConfigurationInjector
 *
 * @internal
 *
 * @todo auto-generated
 */
final class ConfigurationInjectorTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ConfigurationInjector::class), 'Failed to load class ' . ConfigurationInjector::class . '.');
    }
}