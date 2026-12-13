<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\API\XSL;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Module;
use Slothsoft\FarahTesting\Constraints\DOMNodeEqualTo;

/**
 * IncludeTest
 *
 * @see \Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\Files\XmlFileResultBuilder
 * @see \Slothsoft\Farah\Module\DOMWriter\EmbedIncludesDOMWriter
 *
 * @internal
 */
final class IncludeTest extends TestCase {
    
    private FarahUrl $base;
    
    public function setUp(): void {
        $this->base = FarahUrl::createFromReference('farah://slothsoft@test-module');
        Module::registerWithXmlManifestAndDefaultAssets($this->base->getAssetAuthority(), __DIR__ . '/../../../test-files/test-module');
    }
    
    #[Test]
    #[RunInSeparateProcess]
    #[DataProvider('exampleProvider')]
    public function test_linkingResult(string $path, string $expectedFile): void {
        $url = FarahUrl::createFromReference($path, $this->base);
        
        $actual = DOMHelper::loadDocument((string) $url);
        
        $expected = DOMHelper::loadDocument($expectedFile);
        
        $this->assertThat($actual, new DOMNodeEqualTo($expected));
    }
    
    /**
     * @return iterable<array{0: string, 1: string}>
     */
    public static function exampleProvider(): iterable {
        yield 'no include' => [
            '/xsl/import',
            __DIR__ . '/../../../test-files/test-module/xsl/import.xsl'
        ];
        
        yield 'include' => [
            '/xsl/import?includes=embed',
            __DIR__ . '/../../../test-files/test-module/xsl/import-embedded.xsl'
        ];
    }
}