<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\DOMWriter;

use DOMDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\IO\Writable\Delegates\DOMWriterFromDocumentDelegate;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Module;
use Slothsoft\FarahTesting\Constraints\DOMNodeEqualTo;

/**
 * EmbedIncludesDOMWriterTest
 *
 * @see EmbedIncludesDOMWriter
 *
 * @internal
 */
final class EmbedIncludesDOMWriterTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(EmbedIncludesDOMWriter::class), "Failed to load class 'Slothsoft\Farah\Module\DOMWriter\FileInfoDOMWriter'!");
    }
    
    private FarahUrl $base;
    
    public function setUp(): void {
        $this->base = FarahUrl::createFromReference('farah://slothsoft@test-module');
        Module::registerWithXmlManifestAndDefaultAssets($this->base->getAssetAuthority(), __DIR__ . '/../../../test-files/test-module');
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testEmptyDocumentRemainsEmpty(): void {
        $document = new DOMDocument();
        EmbedIncludesDOMWriter::embedIncludes($document, $this->base);
        $this->assertNull($document->documentElement);
    }
    
    #[Test]
    #[RunInSeparateProcess]
    #[DataProvider('exampleProvider')]
    public function test_toDocument(string $inputXML, string $expectedXML): void {
        $delegate = function () use ($inputXML): DOMDocument {
            $document = new DOMDocument();
            $document->loadXML($inputXML);
            return $document;
        };
        
        $source = new DOMWriterFromDocumentDelegate($delegate);
        
        $sut = new EmbedIncludesDOMWriter($source, FarahUrl::createFromReference('farah://test@test'));
        
        $document = new DOMDocument();
        $document->loadXML($expectedXML);
        $this->assertInstanceOf(\DOMElement::class, $document->documentElement);
        
        $this->assertThat($sut->toDocument(), new DOMNodeEqualTo($document));
    }
    
    #[Test]
    #[RunInSeparateProcess]
    #[DataProvider('exampleProvider')]
    public function test_toElement(string $inputXML, string $expectedXML): void {
        $delegate = function () use ($inputXML): DOMDocument {
            $document = new DOMDocument();
            $document->loadXML($inputXML);
            return $document;
        };
        
        $source = new DOMWriterFromDocumentDelegate($delegate);
        
        $sut = new EmbedIncludesDOMWriter($source, FarahUrl::createFromReference('farah://test@test'));
        
        $document = new DOMDocument();
        $document->loadXML($expectedXML);
        $this->assertInstanceOf(\DOMElement::class, $document->documentElement);
        
        $this->assertThat($sut->toElement($document), new DOMNodeEqualTo($document->documentElement));
    }
    
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function exampleProvider(): iterable {
        yield 'skip includes without href' => [
            <<<EOT
<root>
    <include xmlns="http://www.w3.org/1999/XSL/Transform" />
</root>
EOT,
            <<<EOT
<root>
    <include xmlns="http://www.w3.org/1999/XSL/Transform" />
</root>
EOT
        ];
        
        yield 'import url' => [
            <<<EOT
<root>
    <include xmlns="http://www.w3.org/1999/XSL/Transform" href="farah://slothsoft@test-module/xsl/test" />
</root>
EOT,
            <<<EOT
<root xmlns:xsl="http://www.w3.org/1999/XSL/Transform">
	<xsl:template match="something">
		<something />
	</xsl:template>

	<xsl:template match="nothing" />
</root>
EOT
        ];
        
        yield 'only import url once' => [
            <<<EOT
<root>
    <include xmlns="http://www.w3.org/1999/XSL/Transform" href="farah://slothsoft@test-module/xsl/test" />
    <include xmlns="http://www.w3.org/1999/XSL/Transform" href="farah://slothsoft@test-module/xsl/test" />
    <include xmlns="http://www.w3.org/1999/XSL/Transform" href="farah://slothsoft@test-module/xsl/test" />
</root>
EOT,
            <<<EOT
<root xmlns:xsl="http://www.w3.org/1999/XSL/Transform">
	<xsl:template match="something">
		<something />
	</xsl:template>
            
	<xsl:template match="nothing" />
</root>
EOT
        ];
    }
}