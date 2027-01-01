<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Translation;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * LanguageResolverTest
 *
 * @see LanguageResolver
 *
 * @internal
 *
 * @todo auto-generated
 */
final class LanguageResolverTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(LanguageResolver::class), 'Failed to load class ' . LanguageResolver::class . '.');
    }
}