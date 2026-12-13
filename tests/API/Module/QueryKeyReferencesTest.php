<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\API\Module;

use DOMDocument;
use GuzzleHttp\Psr7\Uri;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Core\IO\FileInfo;
use Slothsoft\Core\ServerEnvironment;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Http\MessageFactory;
use Slothsoft\Farah\Module\DOMWriter\AssetManifestDOMWriter;
use Slothsoft\Farah\Module\Module;
use Slothsoft\Farah\RequestStrategy\LookupAssetStrategy;
use Slothsoft\FarahTesting\Constraints\DOMDocumentIsValidAccordingToSchema;

/**
 * QueryKeyReferencesTest
 *
 * @see AssetManifestDOMWriter
 * @see MessageFactory
 * @see LookupAssetStrategy
 *
 * @internal
 */
final class QueryKeyReferencesTest extends TestCase {
    
    #[Test]
    #[RunInSeparateProcess]
    #[PreserveGlobalState(false)]
    public function testNestedQueryKeysValidateAndRoundTripThroughHttp(): void {
        ServerEnvironment::setCacheDirectory(temp_dir(__CLASS__));
        $directory = dirname(__DIR__, 3) . '/test-files/query-keys';
        Module::registerWithXmlManifestAndDefaultAssets('test@query-keys', $directory);
        
        $schema = new DOMDocumentIsValidAccordingToSchema('farah://slothsoft@farah/schema/module/1.1');
        $this->assertThat(FileInfo::readContents($directory . '/manifest.xml'), $schema);
        
        $parent = FarahUrl::createFromReference('farah://test@query-keys/data#xml');
        $document = Module::resolveToDOMWriter($parent)->toDocument();
        $this->assertThat($document->saveXML(), $schema);
        $xpath = DOMHelper::loadXPath($document);
        
        $query = 'search-query[encoded]=%255B%26%2B%23&search-query[expansion_abbr_prefix]=custom-&search-query[type]=Token';
        $expectedHref = '/test@query-keys/data/oracle?search-query%5Bencoded%5D=%255B%26%2B%23&search-query%5Bexpansion_abbr_prefix%5D=custom-&search-query%5Btype%5D=Token';
        $expectedQuery = [
            'search-query' => [
                'encoded' => '%5B&+#',
                'expansion_abbr_prefix' => 'custom-',
                'type' => 'Token'
            ]
        ];
        foreach (['tokens-raw', 'tokens-encoded'] as $name) {
            $node = "/sfm:fragment-info/sfm:document-info[@name='$name']";
            $this->assertSame("farah://test@query-keys/data/oracle?$query", $xpath->evaluate("string($node/@url)"));
            $this->assertSame($query, $xpath->evaluate("string($node/*/@args)"));
            $href = $xpath->evaluate("string($node/@href)");
            $this->assertSame($expectedHref, $href);
            
            $request = MessageFactory::createCustomRequest('GET', new Uri('http://localhost' . $href));
            $this->assertSame($expectedQuery, $request->getQueryParams());
            $response = (new LookupAssetStrategy())->process($request);
            $this->assertSame(200, $response->getStatusCode());
            $payload = new DOMDocument();
            $this->assertTrue($payload->loadXML((string) $response->getBody()));
            $this->assertSame($query, $payload->documentElement?->getAttribute('args'));
        }
        
        $parent = $parent->withQuery('scope[group]=all');
        $document = Module::resolveToDOMWriter($parent)->toDocument();
        $this->assertThat($document->saveXML(), $schema);
        $xpath = DOMHelper::loadXPath($document);
        $this->assertSame('/test@query-keys/data?scope%5Bgroup%5D=all', $xpath->evaluate('string(/sfm:fragment-info/@href)'));
        
        $document = (new AssetManifestDOMWriter($parent))->toDocument();
        $this->assertThat($document->saveXML(), $schema);
        $this->assertSame('/test@query-keys/data?scope%5Bgroup%5D=all#xml', $document->documentElement?->getAttribute('href'));
    }
}
