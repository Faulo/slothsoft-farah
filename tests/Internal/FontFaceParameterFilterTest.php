<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Farah\FarahUrl\FarahUrl;

/**
 * FontFaceParameterFilterTest
 *
 * @see FontFaceParameterFilter
 *
 * @internal
 */
final class FontFaceParameterFilterTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FontFaceParameterFilter::class), 'Failed to load class ' . FontFaceParameterFilter::class . '.');
    }
    
    #[Test]
    public function testBindsSanitizedUrlToCustomArguments(): void {
        $filter = new FontFaceParameterFilter();
        $sanitizers = [...$filter->getValueSanitizers()];
        $sanitizer = $sanitizers[FontFaceParameterFilter::PARAM_ASSETS];
        $url = $sanitizer->apply('//test/fonts');
        $arguments = $filter->bindArguments(['assets' => $url]);
        
        $this->assertInstanceOf(FarahUrl::class, $arguments->assets);
        $this->assertSame('farah://slothsoft@test/fonts', (string) $arguments->assets);
        $this->assertSame($url, $arguments->assets);
    }
    
    #[Test]
    public function testResolvesRelativeReferencesBeforeBinding(): void {
        $filter = new FontFaceParameterFilter();
        $sanitizers = [...$filter->getValueSanitizers()];
        $sanitizer = $sanitizers[FontFaceParameterFilter::PARAM_ASSETS];
        
        $this->assertSame('farah://slothsoft@farah/font-face-generator/fonts', (string) $sanitizer->apply('fonts'));
        $this->assertSame('farah://slothsoft@farah/font-face-generator', (string) $sanitizer->apply(''));
        $this->assertNull($filter->bindArguments(['assets' => $sanitizer->apply(null)])->assets);
    }
}
