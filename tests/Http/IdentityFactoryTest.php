<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Http;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * IdentityFactoryTest
 *
 * @see IdentityFactory
 *
 * @internal
 *
 * @todo auto-generated
 */
final class IdentityFactoryTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(IdentityFactory::class), 'Failed to load class ' . IdentityFactory::class . '.');
    }
}