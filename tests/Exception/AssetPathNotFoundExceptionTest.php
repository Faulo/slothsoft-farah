<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Exception;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * AssetPathNotFoundExceptionTest
 *
 * @see AssetPathNotFoundException
 *
 * @internal
 *
 * @todo auto-generated
 */
final class AssetPathNotFoundExceptionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(AssetPathNotFoundException::class), 'Failed to load class ' . AssetPathNotFoundException::class . '.');
    }
}