<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\API\Dictionary;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Farah\FarahUrl\FarahUrlAuthority;
use Slothsoft\Farah\Module\Module;
use Slothsoft\FarahTesting\Constraints\DOMNodeEqualTo;

/**
 * MiscTransformationsTest
 *
 * @internal
 */
final class MiscTransformationsTest extends TestCase {
    
    public function setUp(): void {
        Module::registerWithXmlManifestAndDefaultAssets(FarahUrlAuthority::createFromVendorAndModule('slothsoft', 'test-dictionary'), __DIR__ . '/../../../test-files/test-dictionary');
    }
    
    #[Test]
    #[RunInSeparateProcess]
    #[DataProvider('autoTranslateProvider')]
    public function test_autoTranslate(string $actualUrl, string $expectedUrl): void {
        Module::registerWithXmlManifestAndDefaultAssets('example@en', __DIR__ . '/../../../test-files/config/en');
        
        $actual = DOMHelper::loadDocument($actualUrl);
        
        $expected = DOMHelper::loadDocument($expectedUrl);
        
        $this->assertThat($actual, new DOMNodeEqualTo($expected));
    }
    
    /**
     * @return iterable<array{0: string, 1: string}>
     */
    public static function autoTranslateProvider(): iterable {
        yield 'translate document' => [
            'farah://slothsoft@test-dictionary/translations/test',
            'farah://slothsoft@test-dictionary/documents/test-transformed-en'
        ];
        
        yield 'translate utf8' => [
            'farah://slothsoft@test-dictionary/translations/utf8',
            'farah://slothsoft@test-dictionary/documents/utf8-transformed-en'
        ];
        
        yield 'lookup via xsl' => [
            'farah://slothsoft@test-dictionary/translations/dictionary',
            'farah://slothsoft@test-dictionary/dictionary/en'
        ];
        
        yield 'lookup via element' => [
            'farah://slothsoft@test-dictionary/translations/lookup',
            'farah://slothsoft@test-dictionary/dictionary/en'
        ];
    }
}
