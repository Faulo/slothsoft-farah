<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Exception;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * ModuleNotFoundExceptionTest
 *
 * @see ModuleNotFoundException
 *
 * @todo auto-generated
 */
final class ModuleNotFoundExceptionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ModuleNotFoundException::class), "Failed to load class 'Slothsoft\Farah\Exception\ModuleNotFoundException'!");
    }
}