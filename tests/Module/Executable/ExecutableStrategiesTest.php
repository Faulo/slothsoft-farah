<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ExecutableStrategiesTest
 *
 * @see ExecutableStrategies
 *
 * @todo auto-generated
 */
final class ExecutableStrategiesTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ExecutableStrategies::class), "Failed to load class 'Slothsoft\Farah\Module\Executable\ExecutableStrategies'!");
    }
}