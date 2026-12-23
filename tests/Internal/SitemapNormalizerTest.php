<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use DOMDocument;
use DOMElement;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Farah\Exception\EmptySitemapException;
use Slothsoft\Farah\Sites\Domain;

/**
 * SitemapNormalizerTest
 *
 * @see SitemapNormalizer
 *
 * @internal
 */
final class SitemapNormalizerTest extends TestCase {
    /** @return iterable<string, array{string, string, string}> */
    public static function vocabularies(): iterable {
        yield 'unversioned configuration stays legacy' => [DOMHelper::NS_FARAH_SITES, '', DOMHelper::NS_FARAH_SITES];
        yield 'configuration v1.0 stays legacy' => [DOMHelper::NS_FARAH_SITES, '1.0', DOMHelper::NS_FARAH_SITES];
        yield 'configuration v2 opts in' => [DOMHelper::NS_FARAH_SITES, '2.0', Domain::NS_RUNTIME];
        yield 'configuration v1 stays legacy' => [DOMHelper::NS_FARAH_SITES, '1.1', DOMHelper::NS_FARAH_SITES];
        yield 'other versions retain existing behavior' => [DOMHelper::NS_FARAH_SITES, '2.1', DOMHelper::NS_FARAH_SITES];
        yield 'foreign namespace does not opt in' => ['urn:example', '2.0', 'urn:example'];
    }
    
    /** @throws \DOMException */
    #[Test]
    #[DataProvider('vocabularies')]
    public function testRuntimeVocabularyRequiresConfigurationV2(string $namespace, string $version, string $expectedNamespace): void {
        $source = new DOMDocument();
        $versionAttribute = $version === '' ? '' : ' version="' . $version . '"';
        $source->loadXML('<domain xmlns="' . $namespace . '"' . $versionAttribute . ' name="example.test"><page name="hello"/></domain>');
        $source->documentURI = 'farah://test@example/source';
        $original = $source->saveXML();
        $output = (new SitemapNormalizer())->normalize($source, 'https');
        $root = $output->documentElement;
        $this->assertInstanceOf(DOMElement::class, $root);
        $this->assertSame($expectedNamespace, $root->namespaceURI);
        $this->assertSame($expectedNamespace === Domain::NS_RUNTIME ? '1.0' : $version, $root->getAttribute('version'));
        $this->assertSame('farah://test@example/source', $output->documentURI);
        $this->assertSame($original, $source->saveXML());
    }
    
    /** @throws \DOMException */
    #[Test]
    public function testEmptySourceIsRejected(): void {
        $this->expectException(EmptySitemapException::class);
        (new SitemapNormalizer())->normalize(new DOMDocument(), 'https');
    }
}

