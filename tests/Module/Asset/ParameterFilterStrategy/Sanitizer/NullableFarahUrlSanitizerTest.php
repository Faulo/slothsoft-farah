<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\Sanitizer;

use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Kernel;
use Slothsoft\Farah\Module\Module;
use stdClass;

/**
 * NullableFarahUrlSanitizerTest
 *
 * @see NullableFarahUrlSanitizer
 *
 * @internal
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class NullableFarahUrlSanitizerTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(NullableFarahUrlSanitizer::class), 'Failed to load class ' . NullableFarahUrlSanitizer::class . '.');
    }
    
    #[Test]
    public function testResolvesReferencesAgainstAnExplicitBase(): void {
        $base = FarahUrl::createFromReference('farah://test@caller/exports');
        $default = FarahUrl::createFromReference('farah://test@caller/exports/default-sets');
        $sanitizer = new NullableFarahUrlSanitizer('default-sets', $base);
        $fromObjects = new NullableFarahUrlSanitizer($default, $base);
        
        $this->assertSame($default, $sanitizer->getDefault());
        $this->assertSame($default, $sanitizer->apply(null));
        $this->assertSame($default, $fromObjects->getDefault());
        $this->assertSame($base, $sanitizer->apply(''));
        
        $custom = FarahUrl::createFromReference('farah://test@caller/exports/custom-sets');
        $this->assertSame($custom, $sanitizer->apply('custom-sets'));
        $this->assertSame($custom, $sanitizer->apply((string) $custom));
        $this->assertSame($custom, $fromObjects->apply($custom));
        $this->assertSame(FarahUrl::createFromReference('custom sets', $base), $sanitizer->apply('custom sets'));
        $this->assertSame($custom, $sanitizer->apply(new class {
            public function __toString(): string {
                return 'custom-sets';
            }
        }));
    }
    
    #[Test]
    public function testUsesItsNullableFallbackForUnusableValues(): void {
        $base = FarahUrl::createFromReference('farah://test@caller/');
        $default = FarahUrl::createFromReference('default-sets', $base);
        $withDefault = new NullableFarahUrlSanitizer($default, $base);
        $withoutDefault = new NullableFarahUrlSanitizer(baseUrl: $base);
        $this->assertNull($withoutDefault->getDefault());
        
        foreach ([null, ['custom-sets'], new stdClass(), 'https://example.com', '../invalid'] as $value) {
            $this->assertSame($default, $withDefault->apply($value));
            $this->assertNull($withoutDefault->apply($value));
        }
    }
    
    #[Test]
    public function testUsesTheCurrentSiteForEachDefault(): void {
        $sanitizer = new NullableFarahUrlSanitizer('default-sets');
        $default = FarahUrl::createFromReference('default-sets', Module::getBaseUrl());
        $this->assertSame($default, $sanitizer->getDefault());
        
        Kernel::setCurrentSitemap('farah://test@sanitizer/sitemap');
        $this->assertSame(FarahUrl::createFromReference('farah://test@sanitizer/custom-sets'), $sanitizer->apply('custom-sets'));
        $this->assertSame(FarahUrl::createFromReference('farah://test@sanitizer/default-sets'), $sanitizer->getDefault());
        $this->assertSame($sanitizer->getDefault(), $sanitizer->apply(null));
        Kernel::clearCurrentSitemap();
        $this->assertSame($default, $sanitizer->getDefault());
    }
    
    #[Test]
    public function testEmptyReferenceResolvesBaseWithNullFallback(): void {
        $base = FarahUrl::createFromReference('farah://test@caller/exports');
        $sanitizer = new NullableFarahUrlSanitizer(baseUrl: $base);
        $normalized = $sanitizer->apply(null);
        
        $this->assertNull($normalized);
        $this->assertSame($base, $sanitizer->apply(''));
        $this->assertSame($base, $sanitizer->apply((string) $base));
    }
}
