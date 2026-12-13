<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\Sanitizer;

use PHPUnit\Framework\TestCase;

/**
 * EnumSanitizerTest
 *
 * @see EnumSanitizer
 */
final class EnumSanitizerTest extends TestCase {
    
    public function testClassExists(): void {
        $this->assertTrue(class_exists(EnumSanitizer::class), 'Failed to load class ' . EnumSanitizer::class . '.');
    }
    
    public function testNumericBackingStringsSelectACaseAndIntegersUseTheDefault(): void {
        $sanitizer = new EnumSanitizer(EEnumSanitizerValue::Fallback);
        
        $this->assertSame(EEnumSanitizerValue::Numeric, $sanitizer->apply('7'));
        $this->assertSame(EEnumSanitizerValue::Fallback, $sanitizer->apply(7));
    }
    
    public function testEmptyInputUsesTheDefaultEvenWhenAnEmptyCaseExists(): void {
        $sanitizer = new EnumSanitizer(EEnumSanitizerValue::Fallback);
        
        $this->assertSame(EEnumSanitizerValue::Fallback, $sanitizer->apply(''));
    }
}

enum EEnumSanitizerValue: string {
    case Fallback = 'fallback';
    case Numeric = '7';
    case Empty = '';
}
