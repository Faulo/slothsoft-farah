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
 * FarahDecoratorTest
 *
 * @see FarahDecorator
 *
 * @internal
 */
final class FarahDecoratorTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FarahDecorator::class), "Failed to load class 'Slothsoft\Farah\LinkDecorator\FarahDecorator'!");
    }
    
    #[Test]
    #[DataProvider('provideLinkedStylesheets')]
    public function test_linkStylesheets(string $input, string $url, string $expected): void {
        $inputDocument = new DOMDocument();
        $inputDocument->loadXML($input);
        
        $sut = new FarahDecorator();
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
<data/>
EOT,
            'farah://slothsoft@test/path',
            <<<EOT
<data><link-stylesheet xmlns="http://schema.slothsoft.net/farah/module" ref="farah://slothsoft@test/path" /></data>
EOT
        ];
    }
    
    #[Test]
    #[DataProvider('provideLinkedScripts')]
    public function test_linkScripts(string $input, string $url, string $expected): void {
        $inputDocument = new DOMDocument();
        $inputDocument->loadXML($input);
        
        $sut = new FarahDecorator();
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
<data/>
EOT,
            'farah://slothsoft@test/path',
            <<<EOT
<data><link-script xmlns="http://schema.slothsoft.net/farah/module" ref="farah://slothsoft@test/path" /></data>
EOT
        ];
    }
    
    #[Test]
    #[DataProvider('provideLinkedModules')]
    public function test_linkModules(string $input, string $url, string $expected): void {
        $inputDocument = new DOMDocument();
        $inputDocument->loadXML($input);
        
        $sut = new FarahDecorator();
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
<data/>
EOT,
            'farah://slothsoft@test/path',
            <<<EOT
<data><link-module xmlns="http://schema.slothsoft.net/farah/module" ref="farah://slothsoft@test/path" /></data>
EOT
        ];
    }
    
    #[Test]
    #[DataProvider('provideLinkedContents')]
    public function test_linkContents(string $input, string $url, string $expected): void {
        $inputDocument = new DOMDocument();
        $inputDocument->loadXML($input);
        
        $sut = new FarahDecorator();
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
<data/>
EOT,
            'farah://slothsoft@test/path',
            <<<EOT
<data><link-content xmlns="http://schema.slothsoft.net/farah/module" ref="farah://slothsoft@test/path" /></data>
EOT
        ];
    }
}