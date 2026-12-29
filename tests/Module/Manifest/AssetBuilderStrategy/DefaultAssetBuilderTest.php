<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Manifest\AssetBuilderStrategy;

use DOMDocument;
use Exception;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\XML\LeanElement;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlAuthority;
use Slothsoft\Farah\Module\Asset\ReferenceResolverStrategy\TransformationReferenceResolver;
use Slothsoft\Farah\Module\Manifest\ManifestInterface;
use Slothsoft\Farah\Module\Manifest\ManifestVocabulary;
use Slothsoft\Farah\Module\Module;
use Slothsoft\Farah\Schema\SchemaLocator;
use UnexpectedValueException;

/**
 * DefaultAssetBuilderTest
 *
 * @see DefaultAssetBuilder
 *
 * @internal
 */
final class DefaultAssetBuilderTest extends TestCase {
    
    #[Test]
    #[RunInSeparateProcess]
    public function testStrategyReuseIsLocalToOneBuilder(): void {
        $authority = FarahUrlAuthority::createFromHttpAuthority('test@reuse');
        $builder = new DefaultAssetBuilder($authority);
        $other = new DefaultAssetBuilder($authority);
        $manifest = $this->createStub(ManifestInterface::class);
        $element = LeanElement::createOneFromArray(ManifestVocabulary::TAG_FRAGMENT, [ManifestVocabulary::ATTR_NAME => 'page']);
        $builder->normalizeElement($element);
        $first = $builder->buildAssetStrategies($manifest, $element);
        $second = $builder->buildAssetStrategies($manifest, $element);
        $separate = $other->buildAssetStrategies($manifest, $element);
        $this->assertSame($first->referenceResolver, $second->referenceResolver);
        $this->assertNotSame($first->referenceResolver, $separate->referenceResolver);
    }
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(DefaultAssetBuilder::class), 'Failed to load class ' . DefaultAssetBuilder::class . '.');
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testNormalizedFragmentRequiresReferenceResolver(): void {
        $builder = new DefaultAssetBuilder(FarahUrlAuthority::createFromVendorAndModule('test', 'fragment'));
        $element = LeanElement::createOneFromArray(ManifestVocabulary::TAG_FRAGMENT, [ManifestVocabulary::ATTR_NAME => 'page']);
        $builder->normalizeElement($element);
        $attributes = $element->getAttributes();
        $this->assertSame(TransformationReferenceResolver::class, $attributes[ManifestVocabulary::ATTR_REFERENCE_RESOLVER]);
        unset($attributes[ManifestVocabulary::ATTR_REFERENCE_RESOLVER]);
        $incomplete = LeanElement::createOneFromArray(ManifestVocabulary::TAG_FRAGMENT, $attributes);
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('Missing "reference-resolver" attribute');
        $builder->buildAssetStrategies($this->createStub(ManifestInterface::class), $incomplete);
    }
    
    /** @throws Exception */
    #[Test]
    #[RunInSeparateProcess]
    public function testManifestSchemaAcceptsReferenceResolver(): void {
        $document = new DOMDocument();
        $this->assertTrue($document->load(dirname(__DIR__, 4) . '/test-files/proxy-streams/manifest.xml'));
        $schema = (new SchemaLocator())->findSchemaLocation($document);
        $this->assertSame('farah://slothsoft@farah/schema/module/1.1', $schema);
        $this->assertTrue($document->schemaValidate($schema));
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testLegacyResourceMetadataSurvivesManifestLookup(): void {
        $directory = dirname(__DIR__, 4) . '/test-files/legacy-resource';
        $document = new DOMDocument();
        $this->assertTrue($document->load($directory . '/manifest.xml'));
        $this->assertTrue($document->schemaValidate('farah://slothsoft@farah/schema/module/1.1'));
        
        Module::registerWithXmlManifestAndDefaultAssets('test@legacy-resource', $directory);
        $url = FarahUrl::createFromReference('farah://test@legacy-resource/data');
        $asset = Module::resolveToAsset($url);
        $this->assertSame('https://example.invalid/data', $asset->getManifestElement()->getAttribute(ManifestVocabulary::ATTR_SRC));
        $this->assertSame('https://example.invalid/origin', $asset->getChildManifestElement('origin')->getAttribute(ManifestVocabulary::ATTR_HREF));
        $this->assertSame('table', $asset->getChildManifestElement('format')->getAttribute('output'));
        $result = Module::resolveToResult($url);
        $this->assertSame('application/xml', $result->lookupMimeType());
        $this->assertSame('fragment-info', $result->lookupDOMWriter()->toDocument()->documentElement?->localName);
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testManifestSchemaRejectsClosure(): void {
        $document = new DOMDocument();
        $document->loadXML('<assets xmlns="http://schema.slothsoft.net/farah/module" version="1.1"><closure name="unused"/></assets>');
        $previous = libxml_use_internal_errors(true);
        try {
            $this->assertFalse($document->schemaValidate('farah://slothsoft@farah/schema/module/1.1'));
            $error = libxml_get_last_error();
            $this->assertNotFalse($error);
            $this->assertStringContainsString('closure', $error->message);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
    }
}
