<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Result;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ResultContainerTest
 *
 * @see ResultContainer
 *
 * @internal
 *
 * @todo auto-generated
 */
final class ResultContainerTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ResultContainer::class), 'Failed to load class ' . ResultContainer::class . '.');
    }
}