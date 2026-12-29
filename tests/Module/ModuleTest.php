<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module;

use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Depends;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Core\FileSystem;
use Slothsoft\Core\IO\FileInfo;
use Slothsoft\Core\ServerEnvironment;
use Slothsoft\Farah\Exception\FileNotFoundException;
use Slothsoft\Farah\Exception\ModuleNotFoundException;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlAuthority;
use Slothsoft\Farah\Kernel;
use Slothsoft\Farah\Module\Manifest\AssetBuilderStrategy\AssetBuilderStrategyInterface;
use Slothsoft\Farah\Module\Manifest\AssetBuilderStrategy\DefaultAssetBuilder;
use Slothsoft\Farah\Module\Manifest\ManifestInterface;
use Slothsoft\Farah\Module\Manifest\ManifestVocabulary;
use Slothsoft\Farah\Module\Manifest\ManifestStrategies;
use Slothsoft\Farah\Module\Manifest\TreeLoaderStrategy\TreeLoaderStrategyInterface;
use Slothsoft\Farah\Module\Manifest\TreeLoaderStrategy\XmlTreeLoader;
use Slothsoft\Farah\RequestStrategy\LookupAssetStrategy;
use Slothsoft\FarahTesting\TestUtils;

/**
 * ModuleTest
 *
 * @see Module
 *
 * @internal
 */
final class ModuleTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(Module::class), "Failed to load class 'Slothsoft\Farah\Module\Module'!");
    }
    
    public function setUp(): void {
        TestUtils::changeWorkingDirectoryToComposerRoot();
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testGetBaseUrl(): void {
        $expected = FarahUrl::createFromReference('farah://slothsoft@farah');
        
        Kernel::clearCurrentSitemap();
        
        $actual = Module::getBaseUrl();
        
        $this->assertEquals($expected, $actual);
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testGetBaseUrlUsesLatestRegisteredModule(): void {
        $expected = FarahUrl::createFromReference('farah://vendor@module');
        
        Kernel::clearCurrentSitemap();
        
        Module::register('vendor@module', temp_dir(__CLASS__), new ManifestStrategies($this->createMock(TreeLoaderStrategyInterface::class), $this->createMock(AssetBuilderStrategyInterface::class)));
        
        $actual = Module::getBaseUrl();
        
        $this->assertEquals($expected, $actual);
    }
    
    #[Test]
    #[RunInSeparateProcess]
    #[DataProvider('nonDefaultRegistrationProvider')]
    public function testRegistrationCanPreserveDefault(bool $useXmlHelper): void {
        $mainAuthority = FarahUrlAuthority::createFromVendorAndModule('slothsoft', 'test-main');
        $fixtureAuthority = FarahUrlAuthority::createFromVendorAndModule('slothsoft', 'test-fixtures');
        $fixtureDirectory = 'test-files/test-module';
        Module::registerWithXmlManifestAndDefaultAssets($mainAuthority, 'test-files/http-downloads');
        
        if ($useXmlHelper) {
            Module::registerWithXmlManifestAndDefaultAssets('slothsoft@test-fixtures', $fixtureDirectory, makeDefault: false);
        } else {
            $strategies = new ManifestStrategies(new XmlTreeLoader(), new DefaultAssetBuilder($fixtureAuthority));
            Module::register($fixtureAuthority, $fixtureDirectory, $strategies, makeDefault: false);
        }
        
        $this->assertSame($mainAuthority, Module::getDefaultModule());
        
        $strategy = new LookupAssetStrategy();
        $unqualified = new ServerRequest('GET', 'https://localhost/layout');
        $this->assertEquals(FarahUrl::createFromComponents($mainAuthority, '/layout'), $strategy->createUrl($unqualified));
        $this->assertSame(200, $strategy->process($unqualified)->getStatusCode());
        
        $qualified = new ServerRequest('GET', 'https://localhost/slothsoft@test-fixtures/data');
        $this->assertEquals(FarahUrl::createFromComponents($fixtureAuthority, '/data'), $strategy->createUrl($qualified));
        $response = $strategy->process($qualified);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertStringStartsWith('application/xml', $response->getHeaderLine('Content-Type'));
        $this->assertStringEqualsFile($fixtureDirectory . '/data.xml', (string) $response->getBody());
    }
    
    /**
     * @return iterable<array{bool}>
     */
    public static function nonDefaultRegistrationProvider(): iterable {
        yield 'direct registration' => [false];
        yield 'XML registration helper' => [true];
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testGetBaseUrlUsesKernelSitemapBeforeSelectedDefault(): void {
        $builtInAuthority = Module::getDefaultModule();
        $fallbackAuthority = FarahUrlAuthority::createFromVendorAndModule('slothsoft', 'test-module');
        Module::registerWithXmlManifestAndDefaultAssets($fallbackAuthority, 'test-files/test-module', makeDefault: false);
        
        Kernel::setCurrentSitemap('farah://slothsoft@farah/');
        Module::setDefaultModule('slothsoft@test-module');
        
        $this->assertSame($fallbackAuthority, Module::getDefaultModule());
        $this->assertEquals(FarahUrl::createFromComponents($builtInAuthority), Module::getBaseUrl());
        
        Kernel::clearCurrentSitemap();
        
        $this->assertEquals(FarahUrl::createFromComponents($fallbackAuthority), Module::getBaseUrl());
        Module::setDefaultModule($builtInAuthority);
        $this->assertSame($builtInAuthority, Module::getDefaultModule());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testCannotSelectUnregisteredModuleAsDefault(): void {
        $this->expectException(ModuleNotFoundException::class);
        Module::setDefaultModule('slothsoft@unregistered');
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function test_clearAllCachedAssets_phpinfoPrintsServer(): void {
        $_SERVER['TEST_VARIABLE'] = 'test_clearAllCachedAssets';
        $expected = FileInfo::readContents('farah://slothsoft@farah/phpinfo');
        $this->assertStringContainsString('test_clearAllCachedAssets', $expected);
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function test_clearAllCachedAssets_isNecessary(): void {
        $_SERVER['TEST_VARIABLE'] = 'test_clearAllCachedAssets expected';
        $expected = FileInfo::readContents('farah://slothsoft@farah/phpinfo');
        $this->assertStringContainsString('test_clearAllCachedAssets expected', $expected);
        
        $_SERVER['TEST_VARIABLE'] = 'test_clearAllCachedAssets actual';
        $actual = FileInfo::readContents('farah://slothsoft@farah/phpinfo');
        $this->assertStringContainsString('test_clearAllCachedAssets expected', $actual);
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function test_clearAllCachedAssets_works(): void {
        $_SERVER['TEST_VARIABLE'] = 'test_clearAllCachedAssets expected';
        $expected = FileInfo::readContents('farah://slothsoft@farah/phpinfo');
        $this->assertStringContainsString('test_clearAllCachedAssets expected', $expected);
        
        Module::clearAllCachedAssets();
        
        $_SERVER['TEST_VARIABLE'] = 'test_clearAllCachedAssets actual';
        $actual = FileInfo::readContents('farah://slothsoft@farah/phpinfo');
        $this->assertStringContainsString('test_clearAllCachedAssets actual', $actual);
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testCanNotLoadMissingModule(): void {
        $authority = FarahUrlAuthority::createFromVendorAndModule('slothsoft', 'test');
        Module::registerWithXmlManifestAndDefaultAssets($authority, 'test-files/missing');
        
        $this->expectException(FileNotFoundException::class);
        Module::resolveToResult(FarahUrl::createFromComponents($authority));
    }
    
    private function loadTestModule(string $directory): ManifestInterface {
        FileSystem::removeDir(ServerEnvironment::getCacheDirectory(), true);
        $authority = FarahUrlAuthority::createFromVendorAndModule('slothsoft', 'test');
        Module::registerWithXmlManifestAndDefaultAssets($authority, $directory);
        return Module::resolveToManifest(FarahUrl::createFromComponents($authority));
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testCanLoadTestModule(): string {
        $directory = 'test-files' . DIRECTORY_SEPARATOR . 'test-module';
        $manifest = $this->loadTestModule($directory);
        $this->assertEquals($manifest, Module::resolveToManifest($manifest->createUrl()));
        return $directory;
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testModuleCacheUsesAbsoluteManifestDirectory(): void {
        $authority = FarahUrlAuthority::createFromVendorAndModule('slothsoft', 'test-cache-path');
        $relativeDirectory = 'test-files' . DIRECTORY_SEPARATOR . 'test-module';
        $url = FarahUrl::createFromComponents($authority, '/document');
        
        Module::registerWithXmlManifestAndDefaultAssets($authority, $relativeDirectory);
        Module::resolveToAsset($url);
        
        $absoluteDirectory = realpath($relativeDirectory);
        $this->assertIsString($absoluteDirectory);
        chdir(temp_dir(__CLASS__));
        Module::registerWithXmlManifestAndDefaultAssets($authority, $absoluteDirectory);
        
        $stream = Module::resolveToResult($url)->lookupStreamWriter()->toStream();
        $this->assertSame(filesize($absoluteDirectory . DIRECTORY_SEPARATOR . 'document.html'), $stream->getSize());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    #[DataProvider('modulePathProvider')]
    #[Depends('testCanLoadTestModule')]
    public function testModuleUsesManifestDirectory(string $path, string $manifestDirectory): void {
        $manifest = $this->loadTestModule($manifestDirectory);
        $mime = $manifest->lookupAsset($path)
            ->lookupExecutable()
            ->lookupDefaultResult()
            ->lookupMimeType();
        
        $this->assertEquals('application/xml', $mime);
    }
    
    /**
     * @return iterable<array{string}>
     */
    public static function modulePathProvider(): iterable {
        yield 'main module' => [
            '/'
        ];
        yield 'main module fragment' => [
            '/test'
        ];
        yield 'sub module' => [
            '/submodule'
        ];
        yield 'sub module fragment' => [
            '/submodule/test'
        ];
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testCanLoadImportModule(): string {
        $directory = 'test-files' . DIRECTORY_SEPARATOR . 'test-import';
        $manifest = $this->loadTestModule($directory);
        $this->assertEquals($manifest, Module::resolveToManifest($manifest->createUrl()));
        return $directory;
    }
    
    #[Test]
    #[RunInSeparateProcess]
    #[DataProvider('importPathProvider')]
    #[Depends('testCanLoadImportModule')]
    public function testModuleCanImportAssets(string $path, string $manifestDirectory): void {
        $manifest = $this->loadTestModule($manifestDirectory);
        $mime = $manifest->lookupAsset($path)
            ->lookupExecutable()
            ->lookupDefaultResult()
            ->lookupMimeType();
        
        $this->assertEquals('application/xml', $mime);
    }
    
    /**
     * @return iterable<array{string}>
     */
    public static function importPathProvider(): iterable {
        $hierarchy = [
            'import' => [
                'query' => [],
                'fragment' => []
            ],
            'result-import' => [],
            'result-use-manifest' => [
                'fragment' => []
            ],
            'result-use-document' => [
                'fragment' => []
            ],
            'result-use-document-no-name' => [],
            'result-use-document-no-name-traversal' => [],
            'result-use-document-no-name-root' => [],
            'result-use-document-no-name-farah' => [],
            'result-use-document-renamed' => [
                'renamed' => []
            ],
            'result-use-document-nested' => [
                'nested' => []
            ]
        ];
        
        $traverse = static function (array $hierarchy, array $segments = []) use (&$traverse): iterable {
            yield $segments;
            foreach ($hierarchy as $key => $value) {
                yield from $traverse($value, [
                    ...$segments,
                    $key
                ]);
            }
        };
        
        foreach ($traverse($hierarchy) as $segments) {
            $path = '/' . implode('/', $segments);
            yield $path => [
                $path
            ];
        }
    }
    
    #[Test]
    #[RunInSeparateProcess]
    #[DataProvider('importAttributeProvider')]
    #[Depends('testCanLoadImportModule')]
    public function testModuleDoesNormalizeAttributes(string $path, string $attribute, string $value, string $manifestDirectory): void {
        $manifest = $this->loadTestModule($manifestDirectory);
        $element = $manifest->lookupAsset($path)->getManifestElement();
        
        $this->assertEquals($value, $element->getAttribute($attribute));
    }
    
    /**
     * @return iterable<array{string, string, string}>
     */
    public static function importAttributeProvider(): iterable {
        yield 'module name' => [
            '/',
            ManifestVocabulary::ATTR_NAME,
            'test'
        ];
        
        yield 'module assetpath' => [
            '/',
            ManifestVocabulary::ATTR_ASSETPATH,
            ''
        ];
        
        yield 'fragment assetpath' => [
            '/import',
            ManifestVocabulary::ATTR_ASSETPATH,
            '/import'
        ];
        
        yield 'use-manifest ref' => [
            '/result-use-manifest/fragment',
            ManifestVocabulary::ATTR_REFERENCE,
            'farah://slothsoft@test/import/fragment'
        ];
        
        yield 'use-document ref' => [
            '/result-use-document/fragment',
            ManifestVocabulary::ATTR_REFERENCE,
            'farah://slothsoft@test/import/fragment'
        ];
        
        yield 'use-manifest url not renamed' => [
            '/result-use-manifest-renamed/renamed',
            ManifestVocabulary::ATTR_REFERENCE,
            'farah://slothsoft@test/import/fragment'
        ];
        
        yield 'use-manifest name renamed' => [
            '/result-use-manifest-renamed/renamed',
            ManifestVocabulary::ATTR_NAME,
            'renamed'
        ];
        
        yield 'use-document url not renamed' => [
            '/result-use-document-renamed/renamed',
            ManifestVocabulary::ATTR_REFERENCE,
            'farah://slothsoft@test/import/fragment'
        ];
        
        yield 'use-document name renamed' => [
            '/result-use-document-renamed/renamed',
            ManifestVocabulary::ATTR_NAME,
            'renamed'
        ];
        
        yield 'use-document name nested' => [
            '/result-use-document-nested/nested',
            ManifestVocabulary::ATTR_NAME,
            'nested'
        ];
        
        yield 'use-document url nested' => [
            '/result-use-document-nested/nested',
            ManifestVocabulary::ATTR_REFERENCE,
            'farah://slothsoft@test/result-use-document-renamed/renamed'
        ];
    }
    
    /**
     * @param array<string, array<string, string>> $elements
     */
    #[Test]
    #[RunInSeparateProcess]
    #[DataProvider('importContentProvider')]
    #[Depends('testCanLoadImportModule')]
    public function testModuleDoesImportInfo(string $path, array $elements, string $manifestDirectory): void {
        $manifest = $this->loadTestModule($manifestDirectory);
        $url = FarahUrl::createFromReference($path, $manifest->createUrl());
        
        $document = DOMHelper::loadDocument((string) $url);
        $document->formatOutput = true;
        $xpath = DOMHelper::loadXPath($document);
        
        foreach ($elements as $tag => $attributes) {
            foreach ($attributes as $name => $value) {
                $query = sprintf('boolean(//sfm:%s[@%s = "%s"])', $tag, $name, $value);
                
                $result = $xpath->evaluate($query);
                
                $this->assertTrue($result, "Failed to find element '$tag' with $name '$value' in '$url':" . PHP_EOL . $document->saveXML());
            }
        }
    }
    
    /**
     * @return iterable<array{string, array<string, array<string, string>>}>
     */
    public static function importContentProvider(): iterable {
        return [
            '/import' => [
                '/import',
                [
                    'fragment-info' => [
                        'url' => 'farah://slothsoft@test/import'
                    ],
                    'manifest-info' => [
                        'url' => 'farah://slothsoft@test/import/fragment'
                    ]
                ]
            ],
            '/result-import' => [
                '/result-import',
                [
                    'fragment-info' => [
                        'url' => 'farah://slothsoft@test/result-import'
                    ],
                    'manifest-info' => [
                        'url' => 'farah://slothsoft@test/import/fragment'
                    ]
                ]
            ],
            '/result-use-manifest' => [
                '/result-use-manifest',
                [
                    'fragment-info' => [
                        'url' => 'farah://slothsoft@test/result-use-manifest'
                    ],
                    'manifest-info' => [
                        'url' => 'farah://slothsoft@test/import/fragment'
                    ]
                ]
            ],
            '/result-use-document' => [
                '/result-use-document',
                [
                    'fragment-info' => [
                        'url' => 'farah://slothsoft@test/result-use-document'
                    ],
                    'document-info' => [
                        'url' => 'farah://slothsoft@test/import/fragment'
                    ],
                    'print-fragment' => [
                        'type' => 'xml'
                    ]
                ]
            ],
            '/result-use-document-no-name' => [
                '/result-use-document',
                [
                    'fragment-info' => [
                        'url' => 'farah://slothsoft@test/result-use-document'
                    ],
                    'document-info' => [
                        'url' => 'farah://slothsoft@test/import/fragment'
                    ],
                    'print-fragment' => [
                        'type' => 'xml'
                    ]
                ]
            ],
            '/result-use-document-with-hash' => [
                '/result-use-document-with-hash',
                [
                    'fragment-info' => [
                        'url' => 'farah://slothsoft@test/result-use-document-with-hash'
                    ],
                    'document-info' => [
                        'url' => 'farah://slothsoft@test/import/fragment#hash'
                    ],
                    'print-fragment' => [
                        'type' => 'xml'
                    ]
                ]
            ],
            '/result-use-document-with-query' => [
                '/result-use-document-with-query',
                [
                    'fragment-info' => [
                        'url' => 'farah://slothsoft@test/result-use-document-with-query'
                    ],
                    'document-info' => [
                        'url' => 'farah://slothsoft@test/import/query?a=1&c'
                    ],
                    'print-query' => [
                        'args' => 'a=1&c'
                    ]
                ]
            ],
            '/result-use-document-with-query-and-arguments' => [
                '/result-use-document-with-query?a=2&d',
                [
                    'fragment-info' => [
                        'url' => 'farah://slothsoft@test/result-use-document-with-query?a=2&d'
                    ],
                    'param' => [
                        'name' => 'a',
                        'value' => '2'
                    ],
                    'document-info' => [
                        'url' => 'farah://slothsoft@test/import/query?a=1&c&d'
                    ],
                    'print-query' => [
                        'args' => 'a=1&c&d'
                    ]
                ]
            ],
            '/result-link-stylesheet' => [
                '/result-link-stylesheet',
                [
                    'fragment-info' => [
                        'url' => 'farah://slothsoft@test/result-link-stylesheet'
                    ],
                    'link-stylesheet' => [
                        'ref' => 'farah://slothsoft@test/import/fragment'
                    ]
                ]
            ],
            '/result-link-script' => [
                '/result-link-script',
                [
                    'fragment-info' => [
                        'url' => 'farah://slothsoft@test/result-link-script'
                    ],
                    'link-script' => [
                        'ref' => 'farah://slothsoft@test/import/fragment'
                    ]
                ]
            ],
            '/result-use-manifest-renamed' => [
                '/result-use-manifest-renamed',
                [
                    'fragment-info' => [
                        'url' => 'farah://slothsoft@test/result-use-manifest-renamed'
                    ],
                    'manifest-info' => [
                        'url' => 'farah://slothsoft@test/import/fragment',
                        'name' => 'renamed'
                    ]
                ]
            ],
            '/result-use-document-renamed' => [
                '/result-use-document-renamed',
                [
                    'fragment-info' => [
                        'url' => 'farah://slothsoft@test/result-use-document-renamed'
                    ],
                    'document-info' => [
                        'url' => 'farah://slothsoft@test/import/fragment',
                        'name' => 'renamed'
                    ]
                ]
            ],
            '/result-use-document-nested' => [
                '/result-use-document-nested',
                [
                    'fragment-info' => [
                        'url' => 'farah://slothsoft@test/result-use-document-nested'
                    ],
                    'document-info' => [
                        'url' => 'farah://slothsoft@test/import/fragment',
                        'name' => 'nested'
                    ]
                ]
            ]
        ];
    }
    
    #[Test]
    #[RunInSeparateProcess]
    #[DataProvider('importUrlProvider')]
    #[Depends('testCanLoadImportModule')]
    public function testModuleCanServeImport(string $expectedPath, string $actualPath, string $manifestDirectory): void {
        $manifest = $this->loadTestModule($manifestDirectory);
        $expectedUrl = FarahUrl::createFromReference($expectedPath, $manifest->createUrl());
        $actualUrl = FarahUrl::createFromReference($actualPath, $manifest->createUrl());
        
        $this->assertFileEquals((string) $expectedUrl, (string) $actualUrl);
    }
    
    /**
     * @return iterable<array{string, string}>
     */
    public static function importUrlProvider(): iterable {
        return [
            '/result-use-manifest' => [
                '/import/fragment',
                '/result-use-manifest/fragment'
            ],
            '/result-use-document' => [
                '/import/fragment',
                '/result-use-document/fragment'
            ],
            '/result-use-template' => [
                '/import/fragment',
                '/result-use-template/fragment'
            ],
            '/result-link-stylesheet' => [
                '/import/fragment',
                '/result-link-stylesheet/fragment'
            ],
            '/result-link-script' => [
                '/import/fragment',
                '/result-link-script/fragment'
            ],
            '/result-use-document-with-hash' => [
                '/import/fragment#hash',
                '/result-use-document-with-hash/fragment'
            ]
        ];
    }
}
