<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\LinkDecorator;

use DOMDocument;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\FarahTesting\Constraints\DOMNodeEqualTo;

/**
 * HtmlDecoratorTest
 *
 * @see HtmlDecorator
 *
 * @internal
 */
final class HtmlDecoratorTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(HtmlDecorator::class), "Failed to load class 'Slothsoft\Farah\LinkDecorator\HtmlDecorator'!");
    }
    
    #[Test]
    #[DataProvider('provideLinkedStylesheets')]
    public function test_linkStylesheets(string $input, string $url, string $expected): void {
        $inputDocument = new DOMDocument();
        $inputDocument->loadXML($input);
        
        $sut = new HtmlDecorator();
        $sut->setTarget($inputDocument);
        
        $sut->linkStylesheets(FarahUrl::createFromReference($url));
        
        $expectedDocument = new DOMDocument();
        $expectedDocument->loadXML($expected);
        
        $this->assertThat($inputDocument, new DOMNodeEqualTo($expectedDocument));
    }
    
    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function provideLinkedStylesheets(): iterable {
        yield 'data' => [
            <<<EOT
<data>
    <element />
</data>
EOT,
            'farah://slothsoft@test/path',
            <<<EOT

<data>
    <element />
    <link rel="stylesheet" type="text/css" xmlns="http://www.w3.org/1999/xhtml" href="/slothsoft@test/path" />
</data>
EOT
        ];
        
        yield 'head' => [
            <<<EOT
<data>
    <head xmlns="http://www.w3.org/1999/xhtml" />
</data>
EOT,
            'farah://slothsoft@test/path',
            <<<EOT
            
<data>
    <head xmlns="http://www.w3.org/1999/xhtml">
        <link rel="stylesheet" type="text/css" xmlns="http://www.w3.org/1999/xhtml" href="/slothsoft@test/path" />
    </head>
</data>
EOT
        ];
    }
    
    #[Test]
    #[DataProvider('provideLinkedScripts')]
    public function test_linkScripts(string $input, string $url, string $expected): void {
        $inputDocument = new DOMDocument();
        $inputDocument->loadXML($input);
        
        $sut = new HtmlDecorator();
        $sut->setTarget($inputDocument);
        
        $sut->linkScripts(FarahUrl::createFromReference($url));
        
        $expectedDocument = new DOMDocument();
        $expectedDocument->loadXML($expected);
        
        $this->assertThat($inputDocument, new DOMNodeEqualTo($expectedDocument));
    }
    
    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function provideLinkedScripts(): iterable {
        yield 'data' => [
            <<<EOT
<data>
    <element />
</data>
EOT,
            'farah://slothsoft@test/path',
            <<<EOT

<data>
    <element />
    <script type="application/javascript" xmlns="http://www.w3.org/1999/xhtml" src="/slothsoft@test/path" defer="defer" />
</data>
EOT
        ];
        
        yield 'head' => [
            <<<EOT
<data>
    <head xmlns="http://www.w3.org/1999/xhtml" />
</data>
EOT,
            'farah://slothsoft@test/path',
            <<<EOT
            
<data>
    <head xmlns="http://www.w3.org/1999/xhtml">
        <script type="application/javascript" xmlns="http://www.w3.org/1999/xhtml" src="/slothsoft@test/path" defer="defer" />
    </head>
</data>
EOT
        ];
    }
    
    #[Test]
    #[DataProvider('provideLinkedModules')]
    public function test_linkModules(string $input, string $url, string $expected): void {
        $inputDocument = new DOMDocument();
        $inputDocument->loadXML($input);
        
        $sut = new HtmlDecorator();
        $sut->setTarget($inputDocument);
        
        $sut->linkModules(FarahUrl::createFromReference($url));
        
        $expectedDocument = new DOMDocument();
        $expectedDocument->loadXML($expected);
        
        $this->assertThat($inputDocument, new DOMNodeEqualTo($expectedDocument));
    }
    
    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function provideLinkedModules(): iterable {
        yield 'data' => [
            <<<EOT
<data>
    <element />
</data>
EOT,
            'farah://slothsoft@test/path',
            <<<EOT
<data>
    <element />
    <script type="module" xmlns="http://www.w3.org/1999/xhtml" src="/slothsoft@test/path" async="async" />
</data>
EOT
        ];
        
        yield 'head' => [
            <<<EOT
<data>
    <head xmlns="http://www.w3.org/1999/xhtml" />
</data>
EOT,
            'farah://slothsoft@test/path',
            <<<EOT
<data>
    <head xmlns="http://www.w3.org/1999/xhtml">
        <script type="module" xmlns="http://www.w3.org/1999/xhtml" src="/slothsoft@test/path" async="async" />
    </head>
</data>
EOT
        ];
    }
    
    #[Test]
    #[DataProvider('provideLinkedContents')]
    public function test_linkContents(string $input, string $url, string $expected): void {
        $inputDocument = new DOMDocument();
        $inputDocument->loadXML($input);
        
        $sut = new HtmlDecorator();
        $sut->setTarget($inputDocument);
        
        $sut->linkContents(FarahUrl::createFromReference($url));
        
        $expectedDocument = new DOMDocument();
        $expectedDocument->loadXML($expected);
        
        $this->assertThat($inputDocument, new DOMNodeEqualTo($expectedDocument));
    }
    
    /**
     * @return iterable<string, array{string, string, string}>
     */
    public static function provideLinkedContents(): iterable {
        yield 'data' => [
            <<<EOT
<data>
    <element />
</data>
EOT,
            'farah://slothsoft@farah/example-domain',
            <<<EOT
<data>
    <element />
    <template xmlns="http://www.w3.org/1999/xhtml" data-url="farah://slothsoft@farah/example-domain" xml:base="farah://slothsoft@farah/example-domain">
        <domain xmlns="http://schema.slothsoft.net/farah/sitemap" xmlns:sfd="http://schema.slothsoft.net/farah/dictionary" xmlns:sfm="http://schema.slothsoft.net/farah/module" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:schemaLocation="http://schema.slothsoft.net/farah/sitemap https://schema.slothsoft.net/farah/sitemap/1.1.xsd" name="example-domain.net" vendor="slothsoft" module="farah" ref="/" status-active="" status-public="" sfd:languages="en-us" version="1.1">
            <file name="sitemap" ref="/sitemap-generator" status-active="" />
        </domain>
    </template>
</data>
EOT
        ];
        
        yield 'head' => [
            <<<EOT
<data>
    <head xmlns="http://www.w3.org/1999/xhtml" />
</data>
EOT,
            'farah://slothsoft@farah/example-domain',
            <<<EOT
<data>
    <head xmlns="http://www.w3.org/1999/xhtml">
        <template xmlns="http://www.w3.org/1999/xhtml" data-url="farah://slothsoft@farah/example-domain" xml:base="farah://slothsoft@farah/example-domain">
            <domain xmlns="http://schema.slothsoft.net/farah/sitemap" xmlns:sfd="http://schema.slothsoft.net/farah/dictionary" xmlns:sfm="http://schema.slothsoft.net/farah/module" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" xsi:schemaLocation="http://schema.slothsoft.net/farah/sitemap https://schema.slothsoft.net/farah/sitemap/1.1.xsd" name="example-domain.net" vendor="slothsoft" module="farah" ref="/" status-active="" status-public="" sfd:languages="en-us" version="1.1">
                <file name="sitemap" ref="/sitemap-generator" status-active="" />
            </domain>
        </template>
    </head>
</data>
EOT
        ];
    }
}