<?php
declare(strict_types = 1);

namespace Slothsoft\Farah;

use DOMDocument;
use DOMElement;
use Ds\Set;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Constraint\IsEqual;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Module;
use Slothsoft\FarahTesting\Constraints\DOMNodeEqualTo;

/**
 * DictionaryTest
 *
 * @see Dictionary
 *
 * @internal
 */
final class DictionaryTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(Dictionary::class), "Failed to load class 'Slothsoft\Farah\Dictionary'!");
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function test_currentLang(): void {
        Module::registerWithXmlManifestAndDefaultAssets('example@en', __DIR__ . '/../test-files/config/en');
        $dict = Dictionary::getInstance();
        
        $this->assertThat($dict->getLang(), new IsEqual('en'));
    }
    
    #[Test]
    #[RunInSeparateProcess]
    #[DataProvider('translateDocumentViaDictionaryProvider')]
    public function test_translateDocumentViaDictionary(string $inputUrl, string $dictionaryUrl, string $language, string $expectedUrl): void {
        Module::registerWithXmlManifestAndDefaultAssets('slothsoft@test-dictionary', __DIR__ . '/../test-files/test-dictionary');
        
        $input = DOMHelper::loadDocument($inputUrl);
        
        $urls = new Set();
        $urls->add(FarahUrl::createFromReference($dictionaryUrl));
        
        $dict = new Dictionary($language);
        $dict->translateDocumentViaDictionary($input, $urls);
        
        $expected = DOMHelper::loadDocument($expectedUrl);
        
        $this->assertThat($input, new DOMNodeEqualTo($expected));
    }
    
    /**
     * @return iterable<array{0: string, 1: string, 2: string, 3: string}>
     */
    public static function translateDocumentViaDictionaryProvider(): iterable {
        yield 'translate document' => [
            'farah://slothsoft@test-dictionary/documents/test',
            'farah://slothsoft@test-dictionary/dictionary',
            'en',
            'farah://slothsoft@test-dictionary/documents/test-translated-en'
        ];
        
        yield 'translate utf8' => [
            'farah://slothsoft@test-dictionary/documents/utf8',
            'farah://slothsoft@test-dictionary/dictionary',
            'en',
            'farah://slothsoft@test-dictionary/documents/utf8-translated-en'
        ];
        
        yield 'translate lookup element' => [
            'farah://slothsoft@test-dictionary/documents/lookup',
            'farah://slothsoft@test-dictionary/dictionary',
            'en',
            'farah://slothsoft@test-dictionary/documents/lookup-translated-en'
        ];
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testEmptyDocumentRemainsEmpty(): void {
        $dictionary = new Dictionary('en');
        $document = new DOMDocument();
        $this->assertSame(0, $dictionary->translateDoc($document, FarahUrl::createFromReference('farah://test@test')));
        $this->assertNull($document->documentElement);
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testNoLanguageHasEmptyXsltValue(): void {
        $this->assertNull(Dictionary::getInstance()->getLang());
        $this->assertSame('', Dictionary::xsltCurrentLanguage());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testNoLanguagePreservesTextWithoutLoadingDictionaries(): void {
        $dictionary = new Dictionary(null, [FarahUrl::createFromReference('farah://missing@dictionary/dictionary')]);
        $original = '  "Original" & <content>  ';
        $this->assertSame($original, Dictionary::xsltLookupText($original));
        $this->assertSame($original, $dictionary->lookupText($original));
        $this->assertSame($original, $dictionary->lookupFragment($original)->textContent);
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testNoLanguagePreservesOriginalFragmentInTargetDocument(): void {
        $source = new DOMDocument();
        $source->loadXML('<span title="keep">original <b>markup</b></span>');
        $root = $source->documentElement;
        $this->assertInstanceOf(DOMElement::class, $root);
        $target = new DOMDocument();
        $fragment = Dictionary::getInstance()->lookupFragment($root, ownerDoc: $target);
        $this->assertSame($target, $fragment->ownerDocument);
        $this->assertSame($source->saveXML($root), $target->saveXML($fragment));
        $this->assertSame($root, $source->documentElement);
    }
    
    /** @return iterable<string, array{bool, string}> */
    public static function languageSelection(): iterable {
        yield 'selected language' => [true, ''];
        yield 'explicit language without selection' => [false, 'en'];
    }
    
    #[Test]
    #[RunInSeparateProcess]
    #[DataProvider('languageSelection')]
    public function testRegisteredDictionaryLookupWithLanguage(bool $selected, string $override): void {
        Module::registerWithXmlManifestAndDefaultAssets('slothsoft@test-dictionary', __DIR__ . '/../test-files/test-dictionary');
        $dictionary = new Dictionary($selected
            ? 'en'
            : null, [FarahUrl::createFromReference('farah://slothsoft@test-dictionary/dictionary')]);
        $source = $this->createStub(DOMWriterInterface::class);
        $source->method('toDocument')->willReturnCallback(function () use ($override): DOMDocument {
            $this->assertSame('hello world!', Dictionary::xsltLookupText('input', language: $override));
            return new DOMDocument();
        });
        $dictionary->render($source, null);
        $this->assertSame($selected
            ? 'en'
            : null, $dictionary->getLang());
        $this->assertNull(Dictionary::getInstance()->getLang());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testLegacyLookupsHonorExplicitLanguageWithoutSelection(): void {
        Module::registerWithXmlManifestAndDefaultAssets('slothsoft@test-module', __DIR__ . '/../test-files/test-module');
        $dictionary = Dictionary::getInstance();
        $this->assertSame('translation-of-test', $dictionary->lookupText('test', 'slothsoft@test-module', 'en-us'));
        $this->assertSame('translation-of-test', $dictionary->lookupFragment('test', 'slothsoft@test-module', 'en-us')->textContent);
        $this->assertNull($dictionary->getLang());
    }
    
    #[Test]
    #[DataProvider('sanitationProvider')]
    public function test_xsltSanitizeKey(string $input, string $expected): void {
        $actual = Dictionary::xsltSanitizeKey($input);
        
        $this->assertSame($expected, $actual);
        $this->assertSame($actual, Dictionary::xsltSanitizeKey($actual));
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testSanitizeKeyDiscardsMalformedUtf8WithoutSubstitution(): void {
        $substitute = mb_substitute_character();
        try {
            mb_substitute_character(ord('Z'));
            $sanitized = Dictionary::xsltSanitizeKey("\xFF0A\x80B.1\xC3");
            $this->assertSame('AB.1', $sanitized);
            $this->assertSame($sanitized, Dictionary::xsltSanitizeKey($sanitized));
            $this->assertSame('', Dictionary::xsltSanitizeKey("\xFF0\x80"));
            $this->assertSame(ord('Z'), mb_substitute_character());
        } finally {
            mb_substitute_character($substitute);
        }
    }
    
    /**
     * @return iterable<array{0: string, 1: string}>
     */
    public static function sanitationProvider(): iterable {
        yield 'empty string' => [
            '',
            ''
        ];
        
        yield 'words stay' => [
            'abcöäüß',
            'abcöäüß'
        ];
        
        yield 'letters stay' => [
            'id023',
            'id023'
        ];
        
        yield 'whitespace go' => [
            "  abc ö \t ä \n ü \r ß  ",
            'abcöäüß'
        ];
        
        yield 'only .-_ stay' => [
            'id.-_:@$%&/\\+,;()[]{}?',
            'id.-_'
        ];
        
        yield 'kanji' => [
            '和　製　漢　字',
            '和製漢字'
        ];
        
        yield 'only letter at beginning' => [
            '0.-A',
            'A'
        ];
        
        yield 'only _ at beginning' => [
            '0.-_',
            '_'
        ];
        
        yield 'middle dot' => [
            'A·B',
            'A·B'
        ];
        
        yield 'name characters only after the start' => [
            "0-.·\u{0301}\u{203F}_A0-.·\u{0301}\u{203F}",
            "_A0-.·\u{0301}\u{203F}"
        ];
        
        yield 'colon is excluded even after the start' => [
            ':first:second',
            'firstsecond'
        ];
        
        yield 'XML name start characters outside the old letter category' => [
            "\u{200C}\u{2070}A",
            "\u{200C}\u{2070}A"
        ];
        
        yield 'supplementary range ends at U+EFFFF' => [
            "\u{F0000}\u{10000}A\u{EFFFF}\u{F0000}",
            "\u{10000}A\u{EFFFF}"
        ];
        
        yield 'name characters without a valid start are discarded' => [
            "0-.·\u{0301}\u{203F}: ",
            ''
        ];
    }
}
