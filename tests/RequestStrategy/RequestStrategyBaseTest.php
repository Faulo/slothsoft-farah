<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\RequestStrategy;

use GuzzleHttp\Psr7\FnStream;
use GuzzleHttp\Psr7\ServerRequest;
use GuzzleHttp\Psr7\Utils;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\StreamInterface;
use Slothsoft\Core\IO\Writable\FilteredStreamWriterInterface;
use Slothsoft\Core\IO\Writable\StreamWriterInterface;
use Slothsoft\Farah\Exception\HttpStatusException;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Http\CachePolicy;
use Slothsoft\Farah\Http\ContentCoding;
use Slothsoft\Farah\Http\StatusCode;
use Slothsoft\Farah\Module\Module;
use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\StreamBuilderStrategyInterface;

/**
 * RequestStrategyBaseTest
 *
 * @see RequestStrategyBase
 * @see https://www.rfc-editor.org/rfc/rfc9110.html#section-14
 *
 * @internal
 */
final class RequestStrategyBaseTest extends TestCase {
    
    #[Test]
    #[RunInSeparateProcess]
    public function testSiteCachePolicyMergesMimePrefixesAndControlsResponse(): void {
        Module::registerWithXmlManifestAndDefaultAssets('example@site', 'test-files/config/routing');
        Module::registerWithXmlManifestAndDefaultAssets('test@downloads', 'test-files/http-downloads');
        $this->assertSame(12, CachePolicy::maxAge('text/html'));
        $this->assertSame(60, CachePolicy::maxAge('text/css'));
        $this->assertSame(300, CachePolicy::maxAge('image/jpeg'));
        $this->assertSame(0, CachePolicy::maxAge('image/svg+xml'));
        $response = (new LookupAssetStrategy())->process(new ServerRequest('GET', 'https://localhost/test@downloads/layout'));
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('must-revalidate, max-age=90', $response->getHeaderLine('Cache-Control'));
    }
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(RequestStrategyBase::class), "Failed to load class 'Slothsoft\Farah\RequestStrategy\RequestStrategyBase'!");
    }
    
    #[Test]
    #[DataProvider('bufferabilityProvider')]
    #[RunInSeparateProcess]
    public function testProcessPreservesBufferabilityWithoutChangingOutputBuffers(bool $bufferable, string $method): void {
        Module::registerWithXmlManifestAndDefaultAssets('test@streaming', dirname(__DIR__, 2) . '/test-files/http-streaming');
        $_GET = $bufferable ? ['buffered' => '1'] : [];
        ob_start();
        try {
            echo 'existing content';
            $level = ob_get_level();
            $url = FarahUrl::createFromReference('farah://test@streaming/events');
            $result = Module::resolveToResult($url);
            $this->assertSame($bufferable, $result->lookupIsBufferable());
            $response = (new LookupAssetStrategy())->process(new ServerRequest($method, (string) $url, ['Accept-Encoding' => 'gzip']));
            $this->assertSame(200, $response->getStatusCode());
            $this->assertSame($bufferable ? 'yes' : 'no', $response->getHeaderLine('X-Accel-Buffering'));
            $this->assertSame('nosniff', $response->getHeaderLine('X-Content-Type-Options'));
            $this->assertSame($level, ob_get_level());
            $this->assertSame('existing content', ob_get_contents());
            if (! $bufferable) {
                $this->assertFalse($response->hasHeader('Content-Encoding'));
                $this->assertFalse($response->hasHeader('Content-Length'));
            }
            if ($method === 'HEAD') {
                $this->assertSame('', (string) $response->getBody());
            } elseif (! $bufferable) {
                $this->assertSame("event:start\ndata:\n\n", $response->getBody()->read(1024));
            }
        } finally {
            ob_end_clean();
        }
    }
    
    /**
     * @return iterable<array{0: bool, 1: string}>
     */
    public static function bufferabilityProvider(): iterable {
        yield 'streaming GET' => [false, 'GET'];
        yield 'streaming HEAD' => [false, 'HEAD'];
        yield 'buffered GET' => [true, 'GET'];
    }
    
    /**
     * @param array<string, string> $headers
     * @param list<string> $expected
     */
    #[Test]
    #[DataProvider('nosniffProvider')]
    #[RunInSeparateProcess]
    public function testStatusHeadersAreNormalizedBeforeApplyingContentTypeOptions(array $headers, array $expected): void {
        $exception = new HttpStatusException('', StatusCode::STATUS_BAD_REQUEST, null, $headers + [
                'X-Example' => ['first', 'second'],
                'x-example' => 'third'
            ]);
        $strategy = new class($exception) extends RequestStrategyBase {
            public function __construct(private HttpStatusException $exception) {
            }
            
            public function createUrl(ServerRequestInterface $request): FarahUrl {
                throw $this->exception;
            }
        };
        $response = $strategy->process(new ServerRequest('GET', 'http://example.test/'));
        $this->assertSame(StatusCode::STATUS_BAD_REQUEST, $response->getStatusCode());
        $this->assertSame(['first', 'second', 'third'], $response->getHeaders()['x-example'] ?? []);
        $this->assertSame($expected, $response->getHeader('X-Content-Type-Options'));
    }
    
    /** @return iterable<string, array{array<string, string>, list<string>}> */
    public static function nosniffProvider(): iterable {
        yield 'typed response' => [['Content-Type' => 'text/plain; charset=UTF-8'], ['nosniff']];
        yield 'missing type' => [[], []];
        yield 'caller supplied header' => [['Content-Type' => 'text/plain', 'X-Content-Type-Options' => 'NOSNIFF'], ['nosniff']];
    }
    
    private const URL = 'farah://test@http-ranges/entity';
    
    private const CONTENT = '0123456789';
    
    private const MODIFIED = 1_700_000_000;
    
    private const LARGE_SIZE = PHP_INT_MAX - PHP_INT_MAX % 10;
    
    #[Test]
    #[DataProvider('singleRangeProvider')]
    #[RunInSeparateProcess]
    public function testSingleRange(?string $range, int $status, ?string $contentRange, string $expected): void {
        $response = $this->request($range === null ? [] : ['Range' => $range]);
        $this->assertRepresentation($response, $status, $contentRange, $expected);
    }
    
    /**
     * @return iterable<array{0: string|null, 1: int, 2: string|null, 3: string}>
     */
    public static function singleRangeProvider(): iterable {
        yield 'no range' => [null, 200, null, self::CONTENT];
        yield 'first byte' => ['bytes=0-0', 206, 'bytes 0-0/10', '0'];
        yield 'last byte' => ['bytes=9-9', 206, 'bytes 9-9/10', '9'];
        yield 'bounded range' => ['bytes=2-5', 206, 'bytes 2-5/10', '2345'];
        yield 'whole representation' => ['bytes=0-9', 206, 'bytes 0-9/10', self::CONTENT];
        yield 'open end' => ['bytes=4-', 206, 'bytes 4-9/10', '456789'];
        yield 'open end from zero' => ['bytes=0-', 206, 'bytes 0-9/10', self::CONTENT];
        yield 'end at entity length' => ['bytes=2-10', 206, 'bytes 2-9/10', '23456789'];
        yield 'end beyond entity length' => ['bytes=2-99', 206, 'bytes 2-9/10', '23456789'];
        yield 'suffix' => ['bytes=-4', 206, 'bytes 6-9/10', '6789'];
        yield 'one byte suffix' => ['bytes=-1', 206, 'bytes 9-9/10', '9'];
        yield 'suffix equals entity length' => ['bytes=-10', 206, 'bytes 0-9/10', self::CONTENT];
        yield 'suffix exceeds entity length' => ['bytes=-11', 206, 'bytes 0-9/10', self::CONTENT];
        yield 'leading zeroes' => ['bytes=0002-0005', 206, 'bytes 2-5/10', '2345'];
        yield 'case insensitive unit' => ['BYTES=2-5', 206, 'bytes 2-5/10', '2345'];
        yield 'list whitespace' => ['bytes= 2-5', 206, 'bytes 2-5/10', '2345'];
        yield 'end at PHP integer limit' => ['bytes=2-' . PHP_INT_MAX, 206, 'bytes 2-9/10', '23456789'];
        yield 'end above PHP integer limit' => ['bytes=2-1000000000000000000000000000000', 206, 'bytes 2-9/10', '23456789'];
        yield 'suffix above PHP integer limit' => ['bytes=-1000000000000000000000000000000', 206, 'bytes 0-9/10', self::CONTENT];
        yield 'two hundred digit end' => ['bytes=2-' . str_repeat('9', 200), 206, 'bytes 2-9/10', '23456789'];
        yield 'two hundred digit suffix' => ['bytes=-' . str_repeat('9', 200), 206, 'bytes 0-9/10', self::CONTENT];
    }
    
    #[Test]
    #[DataProvider('unsatisfiableRangeProvider')]
    #[RunInSeparateProcess]
    public function testUnsatisfiableRange(string $range): void {
        $response = $this->request(['Range' => $range]);
        $this->assertSame(416, $response->getStatusCode());
        $this->assertSame('bytes */10', $response->getHeaderLine('Content-Range'));
        $this->assertNotSame(self::CONTENT, (string) $response->getBody());
    }
    
    /**
     * @return iterable<array{0: string}>
     */
    public static function unsatisfiableRangeProvider(): iterable {
        yield 'start equals size' => ['bytes=10-'];
        yield 'start beyond size' => ['bytes=11-15'];
        yield 'zero length suffix' => ['bytes=-0'];
        yield 'start at PHP integer limit' => ['bytes=' . PHP_INT_MAX . '-'];
        yield 'start above PHP integer limit' => ['bytes=1000000000000000000000000000000-'];
        yield 'both endpoints above PHP integer limit' => ['bytes=1000000000000000000000000000000-1000000000000000000000000000001'];
        yield 'two hundred digit start' => ['bytes=' . str_repeat('9', 200) . '-'];
    }
    
    /**
     * HTTP permits ignoring or rejecting malformed range syntax. It must not
     * turn malformed input into an unrelated successful partial response.
     */
    #[Test]
    #[DataProvider('malformedRangeProvider')]
    #[RunInSeparateProcess]
    public function testMalformedRangeIsIgnoredOrRejected(string $range): void {
        $response = $this->request(['Range' => $range]);
        $this->assertContains($response->getStatusCode(), [200, 400, 416]);
        if ($response->getStatusCode() === 200) {
            $this->assertRepresentation($response, 200, null, self::CONTENT);
        } else {
            $this->assertNotSame(self::CONTENT, (string) $response->getBody());
        }
    }
    
    /**
     * @return iterable<array{0: string}>
     */
    public static function malformedRangeProvider(): iterable {
        yield 'empty set' => ['bytes='];
        yield 'both endpoints absent' => ['bytes=-'];
        yield 'descending endpoints' => ['bytes=7-3'];
        yield 'non decimal start' => ['bytes=a-4'];
        yield 'non decimal end' => ['bytes=2-a'];
        yield 'signed start' => ['bytes=+2-4'];
        yield 'fractional endpoint' => ['bytes=2-4.5'];
        yield 'extra hyphen' => ['bytes=1-2-3'];
        yield 'trailing garbage' => ['bytes=2-4junk'];
        yield 'missing hyphen' => ['bytes=3'];
        yield 'invalid member in set' => ['bytes=0-1,foo'];
    }
    
    #[Test]
    #[DataProvider('ignoredRangeProvider')]
    #[RunInSeparateProcess]
    public function testRangeIsIgnoredWhenNotApplicable(string $method, string $range): void {
        $response = $this->request(['Range' => $range], $method);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertFalse($response->hasHeader('Content-Range'));
        $this->assertSame('10', $response->getHeaderLine('Content-Length'));
        $this->assertSame(in_array($method, ['HEAD', 'OPTIONS'], true) ? '' : self::CONTENT, (string) $response->getBody());
    }
    
    /**
     * @return iterable<array{0: string, 1: string}>
     */
    public static function ignoredRangeProvider(): iterable {
        yield 'unknown range unit' => ['GET', 'items=2-5'];
        yield 'HEAD ignores satisfiable range' => ['HEAD', 'bytes=2-5'];
        yield 'HEAD ignores unsatisfiable range' => ['HEAD', 'bytes=20-'];
        yield 'POST ignores range' => ['POST', 'bytes=2-5'];
        yield 'OPTIONS ignores range' => ['OPTIONS', 'bytes=2-5'];
    }
    
    #[Test]
    #[DataProvider('ifRangeProvider')]
    #[RunInSeparateProcess]
    public function testIfRange(string $validator, bool $matches): void {
        $response = $this->request(['Range' => 'bytes=2-5', 'If-Range' => $validator]);
        $this->assertRepresentation($response, $matches ? 206 : 200, $matches ? 'bytes 2-5/10' : null, $matches ? '2345' : self::CONTENT);
    }
    
    /**
     * @return iterable<array{0: string, 1: bool}>
     */
    public static function ifRangeProvider(): iterable {
        yield 'matching strong ETag' => ['"range-entity"', true];
        yield 'different ETag' => ['"old-entity"', false];
        yield 'weak ETag cannot match' => ['W/"range-entity"', false];
        yield 'matching modification date' => [gmdate('D, d M Y H:i:s \\G\\M\\T', self::MODIFIED), true];
        yield 'stale modification date' => [gmdate('D, d M Y H:i:s \\G\\M\\T', self::MODIFIED - 60), false];
        yield 'invalid validator' => ['not a validator', false];
    }
    
    /**
     * Preconditions must be evaluated before attempting to slice the body.
     * @param array<string, string> $headers
     */
    #[Test]
    #[DataProvider('conditionalRangeProvider')]
    #[RunInSeparateProcess]
    public function testNotModifiedTakesPrecedenceOverRange(array $headers, string $range): void {
        $response = $this->request($headers + ['Range' => $range]);
        $this->assertSame(304, $response->getStatusCode());
        $this->assertFalse($response->hasHeader('Content-Range'));
        $this->assertSame('', (string) $response->getBody());
    }
    
    /**
     * @return iterable<array{0: array<string, string>, 1: string}>
     */
    public static function conditionalRangeProvider(): iterable {
        yield 'ETag with valid range' => [['If-None-Match' => '"range-entity"'], 'bytes=2-5'];
        yield 'weak ETag with valid range' => [['If-None-Match' => 'W/"range-entity"'], 'bytes=2-5'];
        yield 'ETag list with valid range' => [['If-None-Match' => '"old-entity", "range-entity"'], 'bytes=2-5'];
        yield 'ETag wildcard with valid range' => [['If-None-Match' => '*'], 'bytes=2-5'];
        yield 'ETag with unsatisfiable range' => [['If-None-Match' => '"range-entity"'], 'bytes=20-'];
        yield 'date with valid range' => [['If-Modified-Since' => gmdate('D, d M Y H:i:s \\G\\M\\T', self::MODIFIED)], 'bytes=2-5'];
        yield 'date with overflowing range' => [['If-Modified-Since' => gmdate('D, d M Y H:i:s \\G\\M\\T', self::MODIFIED)], 'bytes=2-1000000000000000000000000000000'];
    }
    
    #[Test]
    #[DataProvider('multipleRangeProvider')]
    #[RunInSeparateProcess]
    public function testMultipleRangesAreServedOrIgnored(string $range): void {
        $response = $this->request(['Range' => $range]);
        $this->assertContains($response->getStatusCode(), [200, 206]);
        if ($response->getStatusCode() === 200) {
            $this->assertRepresentation($response, 200, null, self::CONTENT);
            return;
        }
        
        $body = (string) $response->getBody();
        if ($response->hasHeader('Content-Range')) {
            // HTTP permits a subset of the ranges or coalescing nearby ranges.
            $contentRange = $response->getHeaderLine('Content-Range');
            $expected = ['bytes 0-1/10' => '01', 'bytes 8-9/10' => '89', 'bytes 0-9/10' => self::CONTENT];
            $this->assertArrayHasKey($contentRange, $expected);
            $this->assertSame($expected[$contentRange], $body);
        } else {
            $type = $response->getHeaderLine('Content-Type');
            $this->assertMatchesRegularExpression('/^multipart\/byteranges;\s*boundary=(?:"[^"]+"|[^;\s]+)$/i', $type);
            $matched = preg_match('/boundary=(?:"([^"]+)"|([^;\s]+))/i', $type, $matches);
            $this->assertSame(1, $matched);
            $boundary = $matches[1] !== '' ? $matches[1] : $matches[2];
            $this->assertNotSame('', $boundary);
            $this->assertStringEndsWith("--$boundary--", rtrim($body, "\r\n"));
            $parts = explode("--$boundary", $body);
            $this->assertSame('', trim(array_shift($parts), "\r\n"));
            array_pop($parts);
            $expected = ['bytes 0-1/10' => '01', 'bytes 8-9/10' => '89', 'bytes 0-9/10' => self::CONTENT];
            $actual = [];
            foreach ($parts as $part) {
                $this->assertStringStartsWith("\r\n", $part);
                $this->assertStringEndsWith("\r\n", $part);
                $fields = explode("\r\n\r\n", substr($part, 2, -2), 2);
                $this->assertCount(2, $fields);
                $this->assertSame(1, preg_match('/(?:^|\r\n)Content-Range:\s*(bytes \d+-\d+\/10)(?:\r\n|$)/i', $fields[0], $match));
                $contentRange = $match[1] ?? self::fail('Multipart response is missing a Content-Range value.');
                $this->assertArrayHasKey($contentRange, $expected);
                $this->assertArrayNotHasKey($contentRange, $actual);
                $actual[$contentRange] = $fields[1];
            }
            $this->assertNotEmpty($actual);
            foreach ($actual as $contentRange => $content) {
                $this->assertSame($expected[$contentRange], $content);
            }
        }
        if ($response->hasHeader('Content-Length')) {
            $this->assertSame((string) strlen($body), $response->getHeaderLine('Content-Length'));
        }
    }
    
    /**
     * @return iterable<array{0: string}>
     */
    public static function multipleRangeProvider(): iterable {
        yield 'two disjoint ranges' => ['bytes=0-1,8-9'];
        yield 'optional list whitespace' => ['bytes=0-1, 8-9'];
        yield 'bounded and suffix' => ['bytes=0-1,-2'];
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testRangeOffsetsCountBytes(): void {
        $response = $this->request(['Range' => 'bytes=0-1'], 'GET', Utils::streamFor("\0\xffabc"), 5);
        $this->assertRepresentation($response, 206, 'bytes 0-1/5', "\0\xff");
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testNonSeekableSourceWithShortReads(): void {
        $source = Utils::streamFor(self::CONTENT);
        $stream = FnStream::decorate($source, [
            'isSeekable' => static fn(): bool => false,
            'seek' => static function (): void {
                throw new \RuntimeException('The original source is not seekable.');
            },
            'read' => static fn(int $length): string => $source->read(min(2, $length))
        ]);
        $response = $this->request(['Range' => 'bytes=4-7'], 'GET', $stream);
        $this->assertRepresentation($response, 206, 'bytes 4-7/10', '4567');
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testBufferableUnknownSizeSourceCanBeRangedAfterCaching(): void {
        $stream = FnStream::decorate(Utils::streamFor(self::CONTENT), ['getSize' => static fn(): ?int => null]);
        $response = $this->request(['Range' => 'bytes=2-5'], 'GET', $stream);
        $this->assertRepresentation($response, 206, 'bytes 2-5/10', '2345');
    }
    
    /**
     * An empty representation may ignore a Range header or reject it.
     */
    #[Test]
    #[DataProvider('emptyRangeProvider')]
    #[RunInSeparateProcess]
    public function testRangesOnEmptyEntity(string $range): void {
        $response = $this->request(['Range' => $range], 'GET', Utils::streamFor(''), 0);
        $this->assertContains($response->getStatusCode(), [200, 416]);
        if ($response->getStatusCode() === 200) {
            $this->assertRepresentation($response, 200, null, '');
        } else {
            $this->assertSame('bytes */0', $response->getHeaderLine('Content-Range'));
        }
    }
    
    /**
     * @return iterable<array{0: string}>
     */
    public static function emptyRangeProvider(): iterable {
        yield 'bounded' => ['bytes=0-0'];
        yield 'open ended' => ['bytes=0-'];
        yield 'suffix' => ['bytes=-1'];
    }
    
    #[Test]
    #[DataProvider('unknownSizeProvider')]
    #[RunInSeparateProcess]
    public function testUnknownSizeCanIgnoreRange(?int $streamSize, ?int $statSize): void {
        $stream = FnStream::decorate(Utils::streamFor(self::CONTENT), ['getSize' => static fn(): ?int => $streamSize]);
        $response = $this->request(['Range' => 'bytes=2-5'], 'GET', $stream, $statSize, false);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertFalse($response->hasHeader('Content-Range'));
        $this->assertFalse($response->hasHeader('Content-Length'));
        $this->assertSame(self::CONTENT, (string) $response->getBody());
    }
    
    /** @return iterable<array{?int, ?int}> */
    public static function unknownSizeProvider(): iterable {
        yield 'unavailable' => [null, null];
        yield 'negative stream size' => [-1, null];
        yield 'negative size in statistics' => [null, -1];
    }
    
    #[Test]
    #[DataProvider('largeEntityProvider')]
    #[RunInSeparateProcess]
    public function testLargeEntityRange(string $range, string $contentRange, string $expected): void {
        $stream = new RangeEntityStream(self::LARGE_SIZE);
        $response = $this->request(['Range' => $range], 'GET', $stream, null, false);
        $this->assertSame(0, $stream->getBytesRead());
        $this->assertRepresentation($response, 206, $contentRange, $expected);
        $this->assertSame(strlen($expected), $stream->getBytesRead());
    }
    
    /**
     * @return iterable<array{string, string, string}>
     */
    public static function largeEntityProvider(): iterable {
        $size = self::LARGE_SIZE;
        $start = $size - 8;
        $end = $size - 5;
        $last = $size - 1;
        $suffixStart = $size - 4;
        yield 'small endpoints' => ['bytes=2-5', "bytes 2-5/$size", '2345'];
        yield 'large endpoints' => ["bytes=$start-$end", "bytes $start-$end/$size", '2345'];
        yield 'large open-ended start' => ["bytes=$start-", "bytes $start-$last/$size", '23456789'];
        yield 'suffix' => ['bytes=-4', "bytes $suffixStart-$last/$size", '6789'];
        yield 'oversized end clipped to large size' => ["bytes=$start-" . PHP_INT_MAX . '0', "bytes $start-$last/$size", '23456789'];
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testHeadRetainsExactLargeEntityLength(): void {
        $response = $this->request([], 'HEAD', new RangeEntityStream(PHP_INT_MAX), null, false);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame((string) PHP_INT_MAX, $response->getHeaderLine('Content-Length'));
        $this->assertSame('', (string) $response->getBody());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testIfNoneMatchOverridesModificationDate(): void {
        $response = $this->request([
            'Range' => 'bytes=2-5',
            'If-None-Match' => '"another-entity"',
            'If-Modified-Since' => gmdate('D, d M Y H:i:s \\G\\M\\T', self::MODIFIED)
        ]);
        $this->assertRepresentation($response, 206, 'bytes 2-5/10', '2345');
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testNotModifiedDoesNotReadOrSeekSource(): void {
        $stream = new RangeEntityStream(self::LARGE_SIZE, 0);
        $response = $this->request(['If-None-Match' => '"range-entity"', 'Range' => 'bytes=2-5'], 'GET', $stream);
        $this->assertSame(304, $response->getStatusCode());
        $this->assertSame(0, $stream->getBytesRead());
        $this->assertFalse($response->hasHeader('Content-Length'));
        $this->assertSame(0, $stream->tell());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testLargeBufferableRangeIsLazyWhenSizeIsInStatistics(): void {
        $stream = new RangeEntityStream(self::LARGE_SIZE, 4);
        $unknownSizeStream = FnStream::decorate($stream, ['getSize' => static fn(): ?int => null]);
        $response = $this->request(['Range' => 'bytes=2-5'], 'GET', $unknownSizeStream, self::LARGE_SIZE);
        $this->assertSame(0, $stream->getBytesRead());
        $this->assertRepresentation($response, 206, 'bytes 2-5/' . self::LARGE_SIZE, '2345');
        $this->assertSame(4, $stream->getBytesRead());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testTrulyUnknownBufferableSizeIsDiscoveredByCaching(): void {
        $stream = FnStream::decorate(Utils::streamFor(self::CONTENT), ['getSize' => static fn(): ?int => null]);
        $response = $this->request(['Range' => 'bytes=2-5'], 'GET', $stream, null);
        $this->assertRepresentation($response, 206, 'bytes 2-5/10', '2345');
    }
    
    #[Test]
    #[DataProvider('encodedRangeProvider')]
    #[RunInSeparateProcess]
    public function testRangesUseEncodedRepresentationSize(bool $unknownSize, ?string $ifRange, int $status, string $range = 'bytes=2-5'): void {
        $encoded = gzencode(self::CONTENT);
        $this->assertIsString($encoded);
        $stream = Utils::streamFor($encoded);
        if ($unknownSize) {
            $stream = FnStream::decorate($stream, ['getSize' => static fn(): ?int => null]);
        }
        $filter = $this->createMock(FilteredStreamWriterInterface::class);
        $filter->method('toFilteredStream')->willReturn($stream);
        ContentCoding::registerEncodingFilter('gzip', $filter);
        $headers = ['Accept-Encoding' => 'gzip', 'Range' => $range];
        if ($ifRange !== null) {
            $headers['If-Range'] = $ifRange;
        }
        $response = $this->request($headers, 'GET', null, self::LARGE_SIZE, true, 'text/plain');
        $this->assertSame($status, $response->getStatusCode());
        if ($status === 416) {
            $this->assertFalse($response->hasHeader('Content-Encoding'));
            $this->assertSame('text/plain; charset=UTF-8', $response->getHeaderLine('Content-Type'));
            $this->assertSame('bytes */' . strlen($encoded), $response->getHeaderLine('Content-Range'));
            $this->assertSame((string) strlen((string) $response->getBody()), $response->getHeaderLine('Content-Length'));
            return;
        }
        $this->assertSame('gzip', $response->getHeaderLine('Content-Encoding'));
        $this->assertSame('"range-entity-gzip"', $response->getHeaderLine('ETag'));
        $this->assertSame('accept-encoding', $response->getHeaderLine('Vary'));
        $expected = $status === 206 ? substr($encoded, 2, 4) : $encoded;
        $this->assertSame((string) strlen($expected), $response->getHeaderLine('Content-Length'));
        $this->assertSame($status === 206 ? 'bytes 2-5/' . strlen($encoded) : '', $response->getHeaderLine('Content-Range'));
        $this->assertSame($expected, (string) $response->getBody());
    }
    
    /**
     * @return iterable<array{0: bool, 1: string|null, 2: int, 3?: string}>
     */
    public static function encodedRangeProvider(): iterable {
        yield 'native encoded size' => [false, null, 206];
        yield 'unknown encoded size must not use raw statistics' => [true, null, 206];
        yield 'raw ETag does not validate encoding' => [false, '"range-entity"', 200];
        yield 'encoded ETag validates encoding' => [false, '"range-entity-gzip"', 206];
        yield 'encoded unsatisfiable range has a plain error body' => [false, null, 416, 'bytes=999-'];
    }
    
    /**
     * @param array<string, string> $headers
     */
    private function request(array $headers, string $method = 'GET', ?StreamInterface $stream = null, ?int $size = 10, bool $bufferable = true, string $mime = 'application/octet-stream'): ResponseInterface {
        $stream ??= Utils::streamFor(self::CONTENT);
        $writer = $this->createMock(StreamWriterInterface::class);
        $writer->method('toStream')->willReturn($stream);
        $builder = $this->createMock(StreamBuilderStrategyInterface::class);
        $builder->method('buildStreamWriter')->willReturn($writer);
        $builder->method('buildStreamFileName')->willReturn('range-entity.bin');
        $builder->method('buildStreamMimeType')->willReturn($mime);
        $builder->method('buildStreamCharset')->willReturn('');
        $builder->method('buildStreamHash')->willReturn('range-entity');
        $builder->method('buildStreamIsBufferable')->willReturn($bufferable);
        $statistics = ['mtime' => self::MODIFIED];
        if ($size !== null) {
            $statistics['size'] = $size;
        }
        $builder->method('buildStreamFileStatistics')->willReturn($statistics);
        RangeResponseBuilder::$streamBuilder = $builder;
        Module::registerWithXmlManifestAndDefaultAssets('test@http-ranges', dirname(__DIR__, 2) . '/test-files/http-ranges');
        
        // HTTP/1.0 avoids transfer-coding framing in unknown-size body assertions.
        $request = (new ServerRequest($method, self::URL, $headers))->withProtocolVersion('1.0');
        return (new LookupAssetStrategy())->process($request);
    }
    
    private function assertRepresentation(ResponseInterface $response, int $status, ?string $contentRange, string $body): void {
        $this->assertSame($status, $response->getStatusCode());
        $this->assertSame('bytes', $response->getHeaderLine('Accept-Ranges'));
        $this->assertSame('application/octet-stream', $response->getHeaderLine('Content-Type'));
        $this->assertSame((string) strlen($body), $response->getHeaderLine('Content-Length'));
        if ($contentRange === null) {
            $this->assertFalse($response->hasHeader('Content-Range'));
        } else {
            $this->assertSame($contentRange, $response->getHeaderLine('Content-Range'));
        }
        $this->assertSame($body, (string) $response->getBody());
    }
}
