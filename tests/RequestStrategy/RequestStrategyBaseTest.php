<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\RequestStrategy;

use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ServerRequestInterface;
use Slothsoft\Farah\Exception\HttpStatusException;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Http\StatusCode;
use Slothsoft\Farah\Module\Module;

/**
 * RequestStrategyBaseTest
 *
 * @see RequestStrategyBase
 *
 */
final class RequestStrategyBaseTest extends TestCase {
    
    /**
     *
     * @test
     */
    public function testClassExists(): void {
        $this->assertTrue(class_exists(RequestStrategyBase::class), "Failed to load class 'Slothsoft\Farah\RequestStrategy\RequestStrategyBase'!");
    }
    
    /**
     * @dataProvider bufferabilityProvider
     * @runInSeparateProcess
     */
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
    public function bufferabilityProvider(): iterable {
        yield 'streaming GET' => [false, 'GET'];
        yield 'streaming HEAD' => [false, 'HEAD'];
        yield 'buffered GET' => [true, 'GET'];
    }
    
    /**
     * @dataProvider nosniffProvider
     * @runInSeparateProcess
     * @param array<string, string> $headers
     * @param list<string> $expected
     */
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
}
