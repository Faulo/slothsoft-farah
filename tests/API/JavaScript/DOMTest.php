<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\API\JavaScript;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Constraint\IsEqual;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Farah\FarahUrl\FarahUrlAuthority;
use Slothsoft\FarahTesting\Constraints\DOMNodeEqualTo;
use Slothsoft\FarahTesting\FarahServerTestCase;

/**
 * DOMTest
 *
 * @see farah://slothsoft@farah/js/DOM
 *
 * @internal
 */
final class DOMTest extends FarahServerTestCase {
    
    protected static function setUpServer(): void {
        self::$server->setModule(FarahUrlAuthority::createFromVendorAndModule('slothsoft', 'test-module'), 'test-files/test-module');
    }
    
    protected function setUpClient(): void {
        $this->client->request('GET', '/slothsoft@farah/example-page');
    }
    
    #[Test]
    #[DataProvider('provideDocuments')]
    public function test_loadDocument(string $uri, string $expected): void {
        $arguments = [
            $uri
        ];
        
        $actual = $this->client->executeAsyncScript(<<<EOT
async function test(uri) {
    const { default: sut } = await import("/slothsoft@farah/js/DOM");

    const doc = sut.loadDocument(uri);

    return doc.querySelector("h1").textContent;
}
            
import("/slothsoft@farah/js/Test").then(Test => Test.run(test, arguments));
EOT, $arguments);
        
        $this->assertThat($actual, new IsEqual($expected));
    }
    
    #[Test]
    #[DataProvider('provideDocuments')]
    public function test_loadDocumentAsync(string $uri, string $expected): void {
        $arguments = [
            $uri
        ];
        
        $actual = $this->client->executeAsyncScript(<<<EOT
async function test(uri) {
    const { default: sut } = await import("/slothsoft@farah/js/DOM");

    const doc = await sut.loadDocumentAsync(uri);

    return doc.querySelector("h1").textContent;
}

import("/slothsoft@farah/js/Test").then(Test => Test.run(test, arguments));
EOT, $arguments);
        
        $this->assertThat($actual, new IsEqual($expected));
    }
    
    /**
     * @return iterable<array{0: string, 1: string}>
     */
    public static function provideDocuments(): iterable {
        yield 'phpinfo' => [
            '/slothsoft@farah/phpinfo',
            'PHP Version ' . PHP_VERSION
        ];
        
        yield 'HTML' => [
            '/slothsoft@test-module/document',
            'HTML'
        ];
        
        yield 'farah' => [
            'farah://slothsoft@test-module/document',
            'HTML'
        ];
    }
    
    #[Test]
    #[DataProvider('provideTextContent')]
    public function test_loadXML(string $content): void {
        $arguments = [
            $content
        ];
        
        $actual = $this->client->executeAsyncScript(<<<EOT
async function test(content) {
    const { default: sut } = await import("/slothsoft@farah/js/DOM");

    const doc = sut.loadXML("<xml><h1>" + content + "</h1></xml>");

    return doc.querySelector("h1").textContent;
}
            
import("/slothsoft@farah/js/Test").then(Test => Test.run(test, arguments));
EOT, $arguments);
        
        $this->assertThat($actual, new IsEqual($content));
    }
    
    #[Test]
    #[DataProvider('provideTextContent')]
    public function test_saveXML(string $content): void {
        $arguments = [
            $content
        ];
        
        $actual = $this->client->executeAsyncScript(<<<EOT
async function test(content) {
    const { default: sut } = await import("/slothsoft@farah/js/DOM");

    const doc = document.implementation.createDocument(null, "xml");
    doc.documentElement.textContent = content;

    return sut.saveXML(doc);
}
            
import("/slothsoft@farah/js/Test").then(Test => Test.run(test, arguments));
EOT, $arguments);
        
        $this->assertThat($actual, new IsEqual("<xml>$content</xml>"));
    }
    
    /**
     * @return iterable<array{0: string}>
     */
    public static function provideTextContent(): iterable {
        yield [
            'hello world'
        ];
        yield [
            'success'
        ];
    }
    
    #[Test]
    #[DataProvider('provideXPathLiterals')]
    public function test_evaluate_literal(string $query, int|string|bool $expected): void {
        $arguments = [
            $query
        ];
        
        $actual = $this->client->executeAsyncScript(<<<EOT
async function test(query) {
    const { default: sut } = await import("/slothsoft@farah/js/DOM");
            
    return sut.evaluate(query);
}
            
import("/slothsoft@farah/js/Test").then(Test => Test.run(test, arguments));
EOT, $arguments);
        
        $this->assertThat($actual, new IsEqual($expected));
    }
    
    /**
     * @return iterable<array{string, int|string|bool}>
     */
    public static function provideXPathLiterals(): iterable {
        yield 'xmlns' => [
            'count(//html:head)',
            1
        ];
        
        yield 'number' => [
            'count(/*)',
            1
        ];
        
        yield 'addition' => [
            'count(/*) + count(/*)',
            2
        ];
        
        yield 'string' => [
            'local-name(/*)',
            'html'
        ];
        
        yield 'boolean' => [
            'boolean(/*)',
            true
        ];
    }
    
    #[Test]
    #[DataProvider('provideXPathNodes')]
    public function test_evaluate_nodes(string $query): void {
        $arguments = [
            $query
        ];
        
        $actual = $this->client->executeAsyncScript(<<<EOT
async function test(query) {
    const { default: sut } = await import("/slothsoft@farah/js/DOM");
    
    let result = "";
    for (const node of sut.evaluate(query)) {
        result += sut.saveXML(node);
    }
    return result;
}

import("/slothsoft@farah/js/Test").then(Test => Test.run(test, arguments));
EOT, $arguments);
        
        $dom = new DOMHelper();
        $actual = $dom->parse($actual);
        
        $document = DOMHelper::loadDocument('farah://slothsoft@farah/example-page');
        $xpath = DOMHelper::loadXPath($document);
        $expected = $document->createDocumentFragment();
        foreach ($xpath->evaluate($query) as $node) {
            $expected->appendChild($node->cloneNode(true));
        }
        
        $this->assertThat($actual, new DOMNodeEqualTo($expected));
    }
    
    /**
     * @return iterable<array{0: string}>
     */
    public static function provideXPathNodes(): iterable {
        yield 'xmlns' => [
            '//html:head'
        ];
        
        yield 'root' => [
            '/*'
        ];
        yield 'body' => [
            '//html:body/*'
        ];
    }
}