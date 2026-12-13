<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ExecutableContainerTest
 *
 * @see ExecutableContainer
 *
 * @todo auto-generated
 */
final class ExecutableContainerTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ExecutableContainer::class), "Failed to load class 'Slothsoft\Farah\Module\Executable\ExecutableContainer'!");
    }
}