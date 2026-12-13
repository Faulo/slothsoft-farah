<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Result;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ResultStrategiesTest
 *
 * @see ResultStrategies
 *
 * @internal
 *
 * @todo auto-generated
 */
final class ResultStrategiesTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ResultStrategies::class), 'Failed to load class ' . ResultStrategies::class . '.');
    }
}