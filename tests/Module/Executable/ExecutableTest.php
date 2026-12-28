<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\Constraint\IsIdentical;
use PHPUnit\Framework\Constraint\LogicalNot;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Slothsoft\Core\MimeTypeDictionary;
use Slothsoft\Farah\Exception\HttpDownloadAssetException;
use Slothsoft\Farah\Exception\HttpDownloadException;
use Slothsoft\Farah\Exception\HttpDownloadExecutableException;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\ResultBuilderStrategyInterface;
use Slothsoft\Farah\Module\Module;
use Slothsoft\Farah\Module\Result\ResultInterface;
use Slothsoft\Farah\Module\Result\ResultStrategies;
use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\StreamBuilderStrategyInterface;

/**
 * ExecutableTest
 *
 * @see Executable
 *
 * @internal
 */
final class ExecutableTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(Executable::class), "Failed to load class 'Slothsoft\Farah\Module\Executable\Executable'!");
    }
    
    #[Test]
    #[TestWith([false])]
    #[TestWith([true])]
    #[RunInSeparateProcess]
    public function testProxyStreamsShareTargetWritersInEitherLookupOrder(bool $isReversed): void {
        Module::registerWithXmlManifestAndDefaultAssets('test@proxy-streams', dirname(__DIR__, 3) . '/test-files/proxy-streams', makeDefault: false);
        $base = FarahUrl::createFromReference('farah://slothsoft@farah/');
        $cases = [
            ['/current-sitemap/json', '/current-sitemap#json', 'application/json'],
            ['/current-sitemap/json#xml', '/current-sitemap', 'application/xml'],
            ['/current-sitemap/json#json', '/current-sitemap#json', 'application/json'],
            ['/current-sitemap#json', '/current-sitemap#json', 'application/json'],
            ['/current-sitemap#xml', '/current-sitemap', 'application/xml'],
            ['farah://test@proxy-streams/chain', '/current-sitemap#json', 'application/json'],
            ['farah://test@proxy-streams/chain#xml', '/current-sitemap', 'application/xml']
        ];
        if ($isReversed) {
            $cases = array_reverse($cases);
        }
        Module::clearAllCachedAssets();
        for ($round = 0; $round < 2; $round++) {
            foreach ($cases as [$reference, $realReference, $mime]) {
                $url = FarahUrl::createFromReference($reference, $base);
                $result = Module::resolveToResult($url);
                $realUrl = FarahUrl::createFromReference($realReference, $base);
                $real = Module::resolveToResult($realUrl);
                
                $this->assertSame($mime, $result->lookupMimeType(), $reference);
                $this->assertSame($real->createUrl(), $result->createRealUrl(), $reference);
                $this->assertSame($real->lookupStringWriter(), $result->lookupStringWriter(), $reference);
                
                switch ($mime) {
                    case 'application/xml':
                        $this->assertSame($real->lookupDOMWriter()->toDocument(), $result->lookupDOMWriter()->toDocument(), $reference);
                        break;
                    case 'application/json':
                        $this->assertEquals($real->lookupStringWriter()->toString(), $result->lookupStringWriter()->toString());
                        break;
                }
            }
        }
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testPooledHtmlStreamKeepsItsRepresentation(): void {
        Module::clearAllCachedAssets();
        $reference = 'farah://slothsoft@farah/example-page#html';
        $url = FarahUrl::createFromReference($reference);
        $result = Module::resolveToResult($url);
        
        $this->assertSame('text/html', $result->lookupMimeType());
        $this->assertSame($reference, (string) $result->createRealUrl());
        $this->assertNotSame(Module::resolveToResult($url->withFragment('')), $result);
    }
    
    #[Test]
    #[TestWith([''])]
    #[TestWith(['?includes=embed'])]
    #[RunInSeparateProcess]
    public function testXslTemplateStreamProxiesTheTemplateInUse(string $query): void {
        $url = FarahUrl::createFromReference('farah://slothsoft@farah/example-page' . $query . '#xsl-template');
        $templateUrl = FarahUrl::createFromReference('farah://slothsoft@farah/xsl/html' . $query);
        $template = Module::resolveToResult($templateUrl);
        $result = Module::resolveToResult($url);
        
        $this->assertSame($template, Module::resolveToResult($templateUrl->withFragment('xml')));
        $this->assertNotSame($template, $result);
        $this->assertSame($url, $result->createUrl());
        $this->assertSame($templateUrl, $result->createRealUrl());
        $this->assertSame($template->lookupDOMWriter(), $result->lookupDOMWriter());
        $this->assertSame($template->lookupStringWriter(), $result->lookupStringWriter());
        $this->assertSame('application/xslt+xml', $result->lookupMimeType());
        $this->assertSame((string) $templateUrl, $result->lookupDOMWriter()->toDocument()->documentURI);
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testXslSourceKeepsTheAssetUrlInItsMetadata(): void {
        $url = FarahUrl::createFromReference('farah://slothsoft@farah/example-page');
        $source = Module::resolveToResult($url->withFragment('xsl-source'));
        $document = $source->lookupDOMWriter()->toDocument();
        
        $this->assertSame($url->withFragment('xsl-source'), $source->createRealUrl());
        $this->assertSame((string) $url, $document->documentElement?->getAttribute('url'));
    }
    
    #[Test]
    #[TestWith([false])]
    #[TestWith([true])]
    #[RunInSeparateProcess]
    public function testEquivalentStreamsShareCanonicalResultsInEitherOrder(bool $explicitFirst): void {
        Module::registerWithXmlManifestAndDefaultAssets('test@proxy-streams', dirname(__DIR__, 3) . '/test-files/proxy-streams', makeDefault: false);
        $base = FarahUrl::createFromReference('farah://slothsoft@farah/');
        foreach ([
                     ['/xsl/html?includes=embed', 'xml'],
                     ['/xsl/html?includes=embed', 'unknown'],
                     ['/sites', 'xml'],
                     ['/current-sitemap/json', 'json'],
                     ['farah://test@proxy-streams/chain', 'json'],
                     ['/api', 'xsl-source'],
                     ['/api', 'xsl-template']
                 ] as [$path, $selector]) {
            $url = FarahUrl::createFromReference($path, $base);
            $explicit = $url->withFragment($selector);
            $first = Module::resolveToResult($explicitFirst
                ? $explicit
                : $url);
            $second = Module::resolveToResult($explicitFirst
                ? $url
                : $explicit);
            $this->assertSame($first, $second, (string) $explicit);
            $this->assertSame(Module::resolveToExecutable($url)->createUrl(), $first->createUrl());
            $this->assertSame($first, Module::resolveToResult($first->createUrl()));
            if (MimeTypeDictionary::isXml($first->lookupMimeType())) {
                $document = $first->lookupDOMWriter()->toDocument();
                $this->assertSame($document, $second->lookupDOMWriter()->toDocument());
                $this->assertSame((string) $first->createRealUrl(), $document->documentURI);
            }
        }
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testProxyOverridesKeepAnExplicitSelectorWhenTargetDefaultsToXml(): void {
        $url = FarahUrl::createFromReference('farah://slothsoft@farah/current-sitemap/json');
        $default = Module::resolveToResult($url);
        $xml = Module::resolveToResult($url->withFragment('xml'));
        $this->assertNotSame($default, $xml);
        $this->assertSame('application/json', $default->lookupMimeType());
        $this->assertSame('application/xml', $xml->lookupMimeType());
        $this->assertSame('xml', $xml->createUrl()->getFragment());
        $this->assertSame('', $xml->createRealUrl()->getFragment());
        $this->assertSame($xml, Module::resolveToResult($xml->createUrl()));
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testOnlyDefaultReferencesInheritUseAndLinkInstructions(): void {
        Module::registerWithXmlManifestAndDefaultAssets('test@proxy-streams', dirname(__DIR__, 3) . '/test-files/proxy-streams', makeDefault: false);
        $pageUrl = FarahUrl::createFromReference('farah://test@proxy-streams/page');
        $page = Module::resolveToExecutable($pageUrl);
        $alias = Module::resolveToExecutable(FarahUrl::createFromReference('farah://test@proxy-streams/nested'));
        $template = Module::resolveToExecutable(FarahUrl::createFromReference('farah://slothsoft@farah/xsl/html'));
        
        $this->assertSame($alias->lookupUseInstructions(), $page->lookupUseInstructions());
        $this->assertSame($pageUrl, $page->lookupUseInstructions()->rootUrl);
        $this->assertSame($template->createUrl(), $page->lookupUseInstructions()->templateUrl);
        $this->assertSame($page->lookupLinkInstructions(), $alias->lookupLinkInstructions());
        $this->assertCount(1, $alias->lookupLinkInstructions()->scriptUrls);
        $this->assertNotSame($template->lookupLinkInstructions(), $page->lookupLinkInstructions());
        $this->assertSame($template->lookupXmlResult()->lookupDOMWriter(), $alias->lookupResult('xsl-template')->lookupDOMWriter());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testReferencedResultSharesTargetMetadataAndWriters(): void {
        $url = FarahUrl::createFromReference('farah://slothsoft@farah/example-page#xsl-template');
        $result = Module::resolveToResult($url);
        $target = Module::resolveToResult(FarahUrl::createFromReference('farah://slothsoft@farah/xsl/html'));
        
        $this->assertNotSame($target, $result);
        $this->assertSame($url, $result->createUrl());
        $this->assertSame($target->createRealUrl(), $result->createRealUrl());
        $this->assertSame($target->lookupFileWriter(), $result->lookupFileWriter());
        $this->assertSame($target->lookupStreamWriter(), $result->lookupStreamWriter());
        $this->assertSame($target->lookupChunkWriter(), $result->lookupChunkWriter());
        $this->assertSame($target->lookupFileStatistics(), $result->lookupFileStatistics());
        $this->assertSame($target->lookupFileChangeTime(), $result->lookupFileChangeTime());
        $this->assertSame($target->lookupFileSize(), $result->lookupFileSize());
        $this->assertSame($target->lookupFileName(), $result->lookupFileName());
        $this->assertSame($target->lookupCharset(), $result->lookupCharset());
        $this->assertSame($target->lookupHash(), $result->lookupHash());
        $this->assertSame($target->lookupIsBufferable(), $result->lookupIsBufferable());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testCustomStreamReferencePrecedesLocalNormalization(): void {
        Module::registerWithXmlManifestAndDefaultAssets('test@proxy-streams', dirname(__DIR__, 3) . '/test-files/proxy-streams', makeDefault: false);
        $url = FarahUrl::createFromReference('farah://test@proxy-streams/custom?includes=ignore#preview');
        $asset = Module::resolveToAsset($url);
        $target = FarahUrl::createFromReference('farah://slothsoft@farah/xsl/html?includes=embed');
        $this->assertNull($asset->resolveReference());
        $this->assertSame('farah://test@proxy-streams/fixed?includes=ignore', (string) $asset->resolveReference('includes=ignore', 'preview'));
        $this->assertSame($target, $asset->createRealUrl('includes=ignore', 'preview'));
        $executable = Module::resolveToExecutable($url);
        $local = $executable->lookupDefaultResult();
        $result = Module::resolveToResult($url);
        $this->assertSame($local, $executable->lookupResult('unknown'));
        $this->assertNotSame($local, $result);
        $this->assertSame($result, $executable->lookupResult('preview'));
        $this->assertSame($url, $result->createUrl());
        $this->assertSame($target, $result->createRealUrl());
        $this->assertSame('application/xslt+xml', $result->lookupMimeType());
        $this->assertSame(Module::resolveToDOMWriter($target), $result->lookupDOMWriter());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testCustomResolverCanForwardAllStreamsWithoutALocalJsonBuilder(): void {
        Module::registerWithXmlManifestAndDefaultAssets('test@proxy-streams', dirname(__DIR__, 3) . '/test-files/proxy-streams', makeDefault: false);
        $url = FarahUrl::createFromReference('farah://test@proxy-streams/custom?mode=sitemap');
        $default = Module::resolveToResult($url);
        $this->assertSame($default, Module::resolveToResult($url->withFragment('xml')));
        $json = Module::resolveToResult($url->withFragment('json'));
        $this->assertNotSame($default, $json);
        $this->assertSame('application/json', $json->lookupMimeType());
        $this->assertSame($url->withFragment('json'), $json->createUrl());
        $this->assertSame('json', $json->createRealUrl()->getFragment());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testReferenceNodeCanKeepAnExplicitStreamLocal(): void {
        Module::registerWithXmlManifestAndDefaultAssets('test@proxy-streams', dirname(__DIR__, 3) . '/test-files/proxy-streams', makeDefault: false);
        $url = FarahUrl::createFromReference('farah://test@proxy-streams/partial');
        $this->assertSame('application/json', Module::resolveToResult($url)->lookupMimeType());
        $xml = $url->withFragment('xml');
        $result = Module::resolveToResult($xml);
        $this->assertSame($xml, $result->createRealUrl());
        $this->assertSame('null', $result->lookupDOMWriter()->toDocument()->documentElement?->tagName);
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testTemplateReferenceOverrideSelectsThePageBeforeFollowingTheTemplate(): void {
        Module::registerWithXmlManifestAndDefaultAssets('test@proxy-streams', dirname(__DIR__, 3) . '/test-files/proxy-streams', makeDefault: false);
        $alias = FarahUrl::createFromReference('farah://test@proxy-streams/template');
        $page = FarahUrl::createFromReference('farah://slothsoft@farah/example-page');
        $this->assertSame($page->withFragment('xsl-template'), Module::resolveToAsset($alias)->resolveReference());
        $this->assertSame('farah://slothsoft@farah/xsl/html', (string) Module::resolveToResult($alias)->createRealUrl());
        $html = Module::resolveToResult($alias->withFragment('html'));
        $this->assertSame($page->withFragment('html'), $html->createRealUrl());
        $this->assertSame('text/html', $html->lookupMimeType());
        $this->assertSame(Module::resolveToResult($page->withFragment('html'))->lookupStringWriter(), $html->lookupStringWriter());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testTemplateReferenceUsesTheActiveInstruction(): void {
        $page = FarahUrl::createFromReference('farah://slothsoft@farah/example-page');
        $asset = Module::resolveToAsset($page);
        $this->assertNull($asset->resolveReference('load=children', 'xsl-template'));
        $this->assertNull($asset->resolveReference('load=tree', 'xsl-template'));
        $generator = FarahUrl::createFromReference('farah://slothsoft@farah/sitemap-generator#xsl-template');
        $template = FarahUrl::createFromReference('farah://slothsoft@farah/sitemap-generator/template');
        $this->assertSame($template->withFragment('xml'), Module::resolveToAsset($generator)->resolveReference(null, 'xsl-template'));
        $this->assertSame($template, Module::resolveToResult($generator)->createRealUrl());
        $this->assertSame(Module::resolveToDOMWriter($template), Module::resolveToDOMWriter($generator));
    }
    
    #[Test]
    public function testNamedAliasUsesTheNormalizedCacheKeyAndBuilderArgument(): void {
        $canonical = FarahUrlStreamIdentifier::createFromString('json');
        $builder = $this->createMock(ResultBuilderStrategyInterface::class);
        $builder->method('normalizeStreamIdentifier')->willReturnCallback(
            static fn(ExecutableInterface $context, FarahUrlStreamIdentifier $requested) => (string) $requested === 'data'
                ? $canonical
                : $requested
        );
        $executable = new Executable($this->createStub(AssetInterface::class), FarahUrlArguments::createFromValueList([]), new ExecutableStrategies($builder));
        $builder->expects($this->once())->method('buildResultStrategies')
            ->with($this->identicalTo($executable), $this->identicalTo($canonical))
            ->willReturn(new ResultStrategies($this->createStub(StreamBuilderStrategyInterface::class)));
        
        $this->assertSame($executable->lookupResult('data'), $executable->lookupResult('json'));
    }
    
    #[Test]
    #[DataProvider('sameResultProvider')]
    public function test_fragment_doesNotChangeResult(string $url, string $fragment, bool $isIdentical = true): void {
        $url = FarahUrl::createFromReference($url, Module::getBaseUrl());
        
        $left = Module::resolveToResult($url);
        $right = Module::resolveToResult($url->withFragment($fragment));
        
        $this->assertThat($left, $isIdentical
            ? new IsIdentical($right)
            : new LogicalNot(new IsIdentical($right)));
    }
    
    /**
     * @return iterable<array{0: string, 1: string, 2?: bool}>
     */
    public static function sameResultProvider(): iterable {
        yield 'manifest #xml' => [
            '/',
            'xml'
        ];
        yield 'phpinfo default' => [
            '/phpinfo',
            ''
        ];
        yield 'phpinfo #xml' => [
            '/phpinfo',
            'xml'
        ];
        yield 'api #xml' => [
            '/api',
            'xml'
        ];
        yield 'current-sitemap #xml' => [
            '/current-sitemap',
            'xml'
        ];
        yield 'current-sitemap #json' => [
            '/current-sitemap',
            'json',
            false
        ];
        yield 'example-domain #xml' => [
            '/example-domain',
            'xml'
        ];
        yield 'xsl #xml' => [
            '/sitemap-generator',
            'xml'
        ];
        yield 'xsl #xsl-source' => [
            '/sitemap-generator',
            'xsl-source',
            false
        ];
        yield 'xsl #xsl-template' => [
            '/sitemap-generator',
            'xsl-template',
            false
        ];
    }
    
    #[Test]
    #[DataProvider('xmlProvider')]
    public function test_fragment_doesNotChangeDocument(string $url): void {
        $url = FarahUrl::createFromReference($url, Module::getBaseUrl());
        
        $left = Module::resolveToResult($url)->lookupDOMWriter()->toDocument();
        $right = Module::resolveToResult($url->withFragment('xml'))->lookupDOMWriter()->toDocument();
        
        $this->assertThat($left, new IsIdentical($right));
    }
    
    /**
     * @return iterable<array{0: string}>
     */
    public static function xmlProvider(): iterable {
        yield '/' => [
            '/'
        ];
        yield '/phpinfo' => [
            '/phpinfo'
        ];
        yield '/api' => [
            '/api'
        ];
        yield '/current-sitemap' => [
            '/current-sitemap'
        ];
        yield '/example-domain' => [
            '/example-domain'
        ];
        yield '/sitemap-generator' => [
            '/sitemap-generator'
        ];
    }
    
    #[Test]
    #[DataProvider('downloadProvider')]
    #[RunInSeparateProcess]
    public function testResultBuilderCanForceAResponse(string $stage, string $stream, bool $inline): void {
        $type = FarahUrlStreamIdentifier::createFromString($stream);
        $streamBuilder = $this->createMock(StreamBuilderStrategyInterface::class);
        $streamBuilder->method('buildStreamFileName')->willReturn('selected-file.bin');
        $resultStrategies = new ResultStrategies($streamBuilder);
        $replacement = $this->createMock(ResultBuilderStrategyInterface::class);
        $original = $this->createMock(ResultBuilderStrategyInterface::class);
        $original->method('normalizeStreamIdentifier')->willReturnArgument(1);
        $executable = new Executable($this->createMock(AssetInterface::class), FarahUrlArguments::createFromValueList([]), new ExecutableStrategies($original));
        $directResult = $this->createMock(ResultInterface::class);
        $directResult->method('lookupFileName')->willReturn('selected-file.bin');
        switch ($stage) {
            case 'asset':
                $exception = new HttpDownloadAssetException(new ExecutableStrategies($replacement), $inline);
                $replacement->expects(self::once())->method('buildResultStrategies')->with(self::identicalTo($executable), self::identicalTo($type))->willReturn($resultStrategies);
                break;
            case 'result':
                $exception = new HttpDownloadExecutableException($resultStrategies, $inline);
                $replacement->expects(self::never())->method('buildResultStrategies');
                break;
            default:
                $exception = new HttpDownloadException($directResult, $inline);
                $replacement->expects(self::never())->method('buildResultStrategies');
                break;
        }
        $original->expects(self::once())->method('buildResultStrategies')->with(self::identicalTo($executable), self::identicalTo($type))->willThrowException($exception);
        try {
            $executable->lookupResult($type);
            self::fail('The builder must interrupt normal result lookup.');
        } catch (HttpDownloadException $e) {
            $this->assertSame($inline, $e->isInline());
            $this->assertSame('selected-file.bin', $e->getResult()->lookupFileName());
            if ($stage === 'direct') {
                $this->assertSame($exception, $e);
                $this->assertSame($directResult, $e->getResult());
            }
        }
    }
    
    /**
     * @return iterable<array{0: string, 1: string, 2: bool}>
     */
    public static function downloadProvider(): iterable {
        foreach (['asset', 'result', 'direct'] as $stage) {
            foreach (['', 'xml'] as $stream) {
                foreach ([false, true] as $inline) {
                    yield "$stage / $stream / " . ($inline
                            ? 'inline'
                            : 'attachment') => [$stage, $stream, $inline];
                }
            }
        }
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testUnrelatedFailuresAreNotConvertedToDownloadResponses(): void {
        $failure = new RuntimeException('Unable to build the result.');
        $builder = $this->createMock(ResultBuilderStrategyInterface::class);
        $builder->method('normalizeStreamIdentifier')->willReturnArgument(1);
        $builder->method('buildResultStrategies')->willThrowException($failure);
        $executable = new Executable($this->createMock(AssetInterface::class), FarahUrlArguments::createFromValueList([]), new ExecutableStrategies($builder));
        try {
            $executable->lookupDefaultResult();
            self::fail('Expected the original failure.');
        } catch (RuntimeException $e) {
            $this->assertSame($failure, $e);
        }
    }
}
