<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Manifest\AssetBuilderStrategy;

use DOMDocument;
use Exception;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\XML\LeanElement;
use Slothsoft\Farah\FarahUrl\FarahUrlAuthority;
use Slothsoft\Farah\Module\Asset\ReferenceResolverStrategy\TransformationReferenceResolver;
use Slothsoft\Farah\Module\Manifest\Manifest;
use Slothsoft\Farah\Module\Manifest\ManifestInterface;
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
    public function testNormalizedFragmentRequiresReferenceResolver(): void {
        $builder = new DefaultAssetBuilder(FarahUrlAuthority::createFromVendorAndModule('test', 'fragment'));
        $element = LeanElement::createOneFromArray(Manifest::TAG_FRAGMENT, [Manifest::ATTR_NAME => 'page']);
        $builder->normalizeElement($element);
        $attributes = $element->getAttributes();
        $this->assertSame(TransformationReferenceResolver::class, $attributes[Manifest::ATTR_REFERENCE_RESOLVER]);
        unset($attributes[Manifest::ATTR_REFERENCE_RESOLVER]);
        $incomplete = LeanElement::createOneFromArray(Manifest::TAG_FRAGMENT, $attributes);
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
    public function testClassExists(): void {
        $this->assertTrue(class_exists(DefaultAssetBuilder::class), 'Failed to load class ' . DefaultAssetBuilder::class . '.');
    }
}