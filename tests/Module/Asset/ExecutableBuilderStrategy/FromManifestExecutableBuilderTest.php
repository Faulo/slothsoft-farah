<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy;

use DOMDocument;
use DOMNodeList;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Constraint\IsTrue;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Core\FileSystem;
use Slothsoft\Core\IO\FileInfo;
use Slothsoft\Core\ServerEnvironment;

/**
 * FromManifestExecutableBuilderTest
 *
 * @see FromManifestExecutableBuilder
 *
 * @internal
 */
final class FromManifestExecutableBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FromManifestExecutableBuilder::class), "Failed to load class 'Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy\FromManifestExecutableBuilder'!");
    }
    
    #[Test]
    #[RunInSeparateProcess]
    #[DataProvider('provideURLsAndQuery')]
    public function testManifestIsValidXml(string $url, string $_query): void {
        FileSystem::removeDir(ServerEnvironment::getCacheDirectory(), true);
        
        $xml = FileInfo::readContents($url);
        
        $doc = new DOMDocument();
        
        $this->assertThat($doc->loadXML($xml), new IsTrue());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    #[DataProvider('provideURLsAndQuery')]
    public function testManifestContainsDocument(string $url, string $query): void {
        FileSystem::removeDir(ServerEnvironment::getCacheDirectory(), true);
        
        $xpath = DOMHelper::loadXPath(DOMHelper::loadDocument($url));
        
        $result = $xpath->evaluate($query);
        $this->assertInstanceOf(DOMNodeList::class, $result);
        
        $this->assertGreaterThan(0, $result->length);
    }
    
    /**
     * @return array<string, array{string, string}>
     */
    public static function provideURLsAndQuery(): array {
        return [
            "No parameter should load manifest-info" => [
                'farah://slothsoft@farah/',
                '/sfm:fragment-info/sfm:manifest-info'
            ],
            "Parameter 'children' should load document-info for root" => [
                'farah://slothsoft@farah/?load=children',
                '/sfm:fragment-info/sfm:document-info'
            ],
            "Parameter 'children' should load manifest-info for descendants" => [
                'farah://slothsoft@farah/?load=children',
                '/sfm:fragment-info/sfm:document-info/sfm:fragment-info/sfm:manifest-info'
            ],
            "No parameter should load manifest-info for resource-directory" => [
                'farah://slothsoft@farah/js/',
                '/sfm:fragment-info/sfm:manifest-info'
            ],
            "Parameter 'children' should load document-info for resource-directory" => [
                'farah://slothsoft@farah/js/?load=children',
                '/sfm:fragment-info/sfm:document-info'
            ],
            "Parameter 'tree' should load document-info for descendants" => [
                'farah://slothsoft@farah/?load=tree',
                '/sfm:fragment-info/sfm:document-info/sfm:fragment-info/sfm:document-info'
            ]
        ];
    }
}
