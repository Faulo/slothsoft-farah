<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * RequestBuilderTest
 *
 * @see RequestBuilder
 *
 * @internal
 *
 * @todo auto-generated
 */
final class RequestBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(RequestBuilder::class), 'Failed to load class ' . RequestBuilder::class . '.');
    }
}