<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ExecutableInterfaceTest
 *
 * @see ExecutableInterface
 *
 * @todo auto-generated
 */
final class ExecutableInterfaceTest extends TestCase {
    
    #[Test]
    public function testInterfaceExists(): void {
        $this->assertTrue(interface_exists(ExecutableInterface::class), "Failed to load interface 'Slothsoft\Farah\Module\Executable\ExecutableInterface'!");
    }
}