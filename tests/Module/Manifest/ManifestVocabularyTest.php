<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Manifest;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Module;

/**
 * ManifestVocabularyTest
 *
 * @see ManifestVocabulary
 * @see Module
 * @see farah://slothsoft@farah/current-sitemap/json
 *
 * @internal
 */
final class ManifestVocabularyTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ManifestVocabulary::class));
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testReadReferenceFromNormalizedManifest(): void {
        $url = FarahUrl::createFromReference('farah://slothsoft@farah/current-sitemap/json');
        $asset = Module::resolveToAsset($url);
        $node = $asset->getManifestElement();
        $this->assertSame(ManifestVocabulary::TAG_USE_MANIFEST, $node->getTag());
        $this->assertSame('json', $node->getAttribute(ManifestVocabulary::ATTR_NAME));
        $this->assertSame('farah://slothsoft@farah/current-sitemap#json', $node->getAttribute(ManifestVocabulary::ATTR_REFERENCE));
        $this->assertSame('application/json', Module::resolveToResult($url)->lookupMimeType());
    }
}
