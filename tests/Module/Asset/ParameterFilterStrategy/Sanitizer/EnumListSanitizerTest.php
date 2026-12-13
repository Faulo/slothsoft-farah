<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\Sanitizer;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Farah\Module\Asset\ESearchMode;

/**
 * EnumListSanitizerTest
 *
 * @see EnumListSanitizer
 *
 * @internal
 */
final class EnumListSanitizerTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(EnumListSanitizer::class), 'Failed to load class ' . EnumListSanitizer::class . '.');
    }
    
    #[Test]
    public function testResolvesCasesInInputOrder(): void {
        $sanitizer = new EnumListSanitizer(ESearchMode::class);
        $expected = [ESearchMode::Printings, ESearchMode::Names, ESearchMode::Printings];
        
        $this->assertSame($expected, $sanitizer->apply("printings unknown\tnames printings"));
        $this->assertSame($expected, $sanitizer->apply([ESearchMode::Printings, 'unknown', 1, 'names', ['names'], 'printings']));
    }
    
    #[Test]
    public function testRestrictsBothInputFormsToTheAllowedCases(): void {
        $sanitizer = new EnumListSanitizer(ESearchMode::class, [ESearchMode::Printings]);
        $empty = new EnumListSanitizer(ESearchMode::class, []);
        
        $this->assertSame([ESearchMode::Printings], $sanitizer->apply('names printings'));
        $this->assertSame([ESearchMode::Printings], $sanitizer->apply([ESearchMode::Names, 'printings']));
        $this->assertSame([], $sanitizer->apply([]));
        $this->assertSame([], $sanitizer->getDefault());
        $this->assertSame([], $empty->apply('printings'));
        $this->assertSame([], $empty->apply([ESearchMode::Printings, 'printings']));
    }
    
    #[Test]
    public function testResolvesIntegerBackingsFromIntegersAndQueryStrings(): void {
        $sanitizer = new EnumListSanitizer(EEnumListNumber::class);
        $expected = [EEnumListNumber::Seven, EEnumListNumber::Zero];
        
        $this->assertSame($expected, $sanitizer->apply('7 7.5 0 unknown'));
        $this->assertSame($expected, $sanitizer->apply([7, 7.5, '0', ['7']]));
    }
}

enum EEnumListNumber: int {
    case Zero = 0;
    case Seven = 7;
}
