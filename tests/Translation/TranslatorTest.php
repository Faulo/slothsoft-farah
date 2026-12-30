<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Translation;

use DOMDocument;
use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Farah\Dictionary;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Kernel;
use Slothsoft\Farah\Module\Asset\LinkInstructionCollection;
use Slothsoft\Farah\Module\Module;

final class TranslatorTest extends TestCase {
    private const ROOT = __DIR__ . '/../../test-files/';
    
    #[Test]
    #[RunInSeparateProcess]
    public function testLinkedPageWithoutLocalDictionaryUsesRequestLanguageForXsltAndMarkup(): void {
        Module::registerWithXmlManifestAndDefaultAssets('slothsoft@test-dictionary', self::ROOT . 'test-dictionary');
        Module::registerWithXmlManifestAndDefaultAssets('example@module', self::ROOT . 'config/base');
        Module::registerWithXmlManifestAndDefaultAssets('example@site', self::ROOT . 'config/site');
        $url = FarahUrl::createFromReference('farah://example@site/page');
        $xslt = FarahUrl::createFromReference('farah://example@site/xslt');
        $request = new ServerRequest('GET', 'https://example.test/', ['Accept-Language' => 'de']);
        Kernel::setCurrentRequest($request);
        $german = Module::resolveToDOMWriter($url);
        $germanXslt = Module::resolveToDOMWriter($xslt);
        Kernel::setCurrentRequest($request->withCookieParams([Dictionary::KEY_REQUEST_LANG => 'en-us']));
        $english = Module::resolveToDOMWriter($url);
        $page = $english->toDocument()->documentElement;
        $this->assertSame('Welcome', $page?->textContent);
        $this->assertSame('en-us', $page->getAttribute('xml:lang'));
        $this->assertSame('Welcomemissing', Module::resolveToDOMWriter($xslt)->toDocument()->textContent);
        $page = $german->toDocument()->documentElement;
        $this->assertSame('Willkommen', $page?->textContent);
        $this->assertSame('Willkommenmissing', $germanXslt->toDocument()->textContent);
        $this->assertSame('de-de', $page->getAttribute('xml:lang'));
        $this->assertSame('en-us', Dictionary::xsltCurrentLanguage());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testMixedPageRespectsIndividualPassesAndLanguageOverride(): void {
        Module::registerWithXmlManifestAndDefaultAssets('example@module', self::ROOT . 'config/base');
        Module::registerWithXmlManifestAndDefaultAssets('slothsoft@test-module', self::ROOT . 'test-module');
        $context = FarahUrl::createFromReference('farah://slothsoft@test-module/test');
        $links = new LinkInstructionCollection(dictionaryUrls: [FarahUrl::createFromReference('farah://example@module/messages')]);
        $source = $this->createStub(DOMWriterInterface::class);
        $source->method('toDocument')->willReturnCallback(static function (): DOMDocument {
            $document = new DOMDocument();
            $document->loadXML('<page xmlns:sfd="http://schema.slothsoft.net/farah/dictionary"><span data-dict="">test</span><sfd:lookup key="welcome">fallback</sfd:lookup></page>');
            return $document;
        });
        foreach ([
                     [ETranslationMode::Linked, 'en-us', 'testWelcome'],
                     [ETranslationMode::Legacy, 'en-us', 'translation-of-testfallback'],
                     [ETranslationMode::Both, 'en-us', 'translation-of-testWelcome'],
                     [ETranslationMode::Both, null, 'testfallback']
                 ] as [$mode, $language, $expected]) {
            $writer = (new Translator($mode, $language))->translate($source, $context, $links);
            $this->assertSame($expected, $writer->toDocument()->textContent);
        }
        $this->assertNull(Dictionary::getInstance()->getLang());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testNestedFailureRestoresOuterXsltScope(): void {
        $inner = $this->createStub(DOMWriterInterface::class);
        $inner->method('toDocument')->willThrowException(new RuntimeException('failed'));
        $outer = $this->createStub(DOMWriterInterface::class);
        $outer->method('toDocument')->willReturnCallback(function () use ($inner): DOMDocument {
            try {
                (new Dictionary('de-de'))->render($inner, null);
                $this->fail('Expected rendering to fail.');
            } catch (RuntimeException $error) {
                $this->assertSame('failed', $error->getMessage());
            }
            $this->assertSame('en-us', Dictionary::xsltCurrentLanguage());
            return new DOMDocument();
        });
        (new Dictionary('en-us'))->render($outer, null);
        $this->assertSame('', Dictionary::xsltCurrentLanguage());
    }
}
