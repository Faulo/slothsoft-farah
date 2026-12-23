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
    
    /** @throws \JsonException */
    #[Test]
    #[TestWith([false])]
    #[TestWith([true])]
    #[RunInSeparateProcess]
    public function testProxyStreamsPreserveTargetIdentityAndLookupOrder(bool $isReversed): void {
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
                $realUrl = FarahUrl::createFromReference('farah://slothsoft@farah' . $realReference);
                $real = Module::resolveToResult($realUrl);
                
                $this->assertSame($mime, $result->lookupMimeType(), $reference);
                $this->assertSame($real, $result, $reference);
                $this->assertSame((string) $realUrl, (string) $result->createRealUrl()->withQuery(''), $reference);
                $this->assertSame($result, Module::resolveToResult($url));
                $this->assertSame($real->lookupStringWriter()->toString(), $result->lookupStringWriter()->toString());
                if ($mime === 'application/json') {
                    $this->assertIsArray(json_decode($result->lookupStringWriter()->toString(), true, 512, JSON_THROW_ON_ERROR));
                } else {
                    $this->assertSame($real->lookupDOMWriter()->toDocument(), $result->lookupDOMWriter()->toDocument());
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
    }
    
    #[Test]
    #[DataProvider('sameResultProvider')]
    public function test_fragment_doesNotChangeResult(string $url, string $fragment, bool $isIdentical = true): void {
        $url = FarahUrl::createFromReference($url, Module::getBaseUrl());
        
        $left = Module::resolveToResult($url);
        $right = Module::resolveToResult($url->withFragment($fragment));
        
        $this->assertThat($left, $isIdentical ? new IsIdentical($right) : new LogicalNot(new IsIdentical($right)));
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
        $original->method('isDifferentFromDefault')->willReturn(true);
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
                    yield "$stage / $stream / " . ($inline ? 'inline' : 'attachment') => [$stage, $stream, $inline];
                }
            }
        }
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testUnrelatedFailuresAreNotConvertedToDownloadResponses(): void {
        $failure = new RuntimeException('Unable to build the result.');
        $builder = $this->createMock(ResultBuilderStrategyInterface::class);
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
