<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Http;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * WebSchemeTest
 *
 * @see WebScheme
 *
 * @internal
 */
final class WebSchemeTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(WebScheme::class), 'Failed to load class ' . WebScheme::class . '.');
    }
    
    #[Test]
    #[DataProvider('supportedSchemeProvider')]
    public function testNormalize(string $input, string $expected): void {
        $this->assertSame($expected, WebScheme::normalize($input));
    }
    
    /**
     * @return iterable<array{0: string, 1: string}>
     */
    public static function supportedSchemeProvider(): iterable {
        yield 'HTTP' => [
            'HTTP',
            WebScheme::HTTP
        ];
        yield 'HTTPS' => [
            'HTTPS',
            WebScheme::HTTPS
        ];
    }
    
    #[Test]
    public function testNormalizeRejectsUnsupportedScheme(): void {
        $this->expectException(InvalidArgumentException::class);
        WebScheme::normalize('ftp');
    }
}
