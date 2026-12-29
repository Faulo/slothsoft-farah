<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\PathResolverStrategy;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Constraint\IsEqual;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\XML\LeanElement;
use Slothsoft\Farah\Exception\AssetPathNotFoundException;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Manifest\ManifestVocabulary;
use Slothsoft\Farah\Module\Module;
use Slothsoft\FarahTesting\TestUtils;

/**
 * FromFilesystemPathResolverTest
 *
 * @see FromFilesystemPathResolver
 *
 * @internal
 */
final class FromFilesystemPathResolverTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FromFilesystemPathResolver::class), "Failed to load class 'Slothsoft\Farah\Module\Asset\PathResolverStrategy\FromFilesystemPathResolver'!");
    }
    
    private const DIRECTORY = 'test-files/test-paths';
    
    protected function setUp(): void {
        TestUtils::changeWorkingDirectoryToComposerRoot();
    }
    
    /**
     * @param list<string> $expected
     */
    #[Test]
    #[DataProvider('loadChildrenProvider')]
    public function test_loadChildren(?string $mimeType, array $expected): void {
        $root = LeanElement::createOneFromArray(ManifestVocabulary::TAG_RESOURCE_DIRECTORY, [
            ManifestVocabulary::ATTR_TYPE => $mimeType,
            ManifestVocabulary::ATTR_REALPATH => realpath(self::DIRECTORY)
        ]);
        $context = $this->createStub(AssetInterface::class);
        $context->method('getManifestElement')->willReturn($root);
        
        $sut = new FromFilesystemPathResolver();
        $actual = $sut->loadChildren($context);
        $actual = iterator_to_array($actual);
        
        $this->assertThat($actual, new IsEqual($expected));
    }
    
    /**
     * @return iterable<array{string|null, list<string>}>
     */
    public static function loadChildrenProvider(): iterable {
        yield 'no type loads all files' => [
            null,
            [
                'asset.txt',
                'asset.xml',
                'asset.xsl',
                'directory',
                '日本語.xml'
            ]
        ];
        
        yield 'mime type with 1 possible extension skips extension' => [
            'application/xml',
            [
                'asset',
                'directory',
                '日本語'
            ]
        ];
        
        yield 'mime type with multiple extensions' => [
            'application/*',
            [
                'asset.xml',
                'asset.xsl',
                'directory',
                '日本語.xml'
            ]
        ];
    }
    
    /**
     * @param class-string<\Throwable>|null $exception
     */
    #[Test]
    #[DataProvider('pathProvider')]
    public function test_resolvePath(string $url, ?string $exception = null): void {
        if ($exception) {
            $this->expectException($exception);
            Module::resolveToFileWriter(FarahUrl::createFromReference($url));
        } else {
            $file = Module::resolveToFileWriter(FarahUrl::createFromReference($url))->toFile();
            $this->assertFileExists($file->getRealPath());
        }
    }
    
    /**
     * @return iterable<array{0: string, 1?: class-string<\Throwable>|null}>
     */
    public static function pathProvider(): iterable {
        yield 'valid directory' => [
            'farah://slothsoft@farah/js'
        ];
        
        yield 'valid asset' => [
            'farah://slothsoft@farah/js/DOM'
        ];
        
        yield 'missing asset' => [
            'farah://slothsoft@farah/js/missing-asset',
            AssetPathNotFoundException::class
        ];
    }
}