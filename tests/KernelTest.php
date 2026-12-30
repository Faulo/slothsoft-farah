<?php
declare(strict_types = 1);

namespace Slothsoft\Farah;

use GuzzleHttp\Psr7\Response;
use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use RuntimeException;
use Slothsoft\Core\Configuration\ConfigurationRequiredException;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Http\StatusCode;
use Slothsoft\Farah\Module\Module;
use Slothsoft\Farah\RequestStrategy\RequestStrategyInterface;
use Slothsoft\Farah\ResponseStrategy\ResponseStrategyInterface;

/**
 * KernelTest
 *
 * @see Kernel
 *
 * @internal
 */
final class KernelTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(Kernel::class), "Failed to load class 'Slothsoft\Farah\Kernel'!");
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testTrackingDefaultsToDisabled(): void {
        $this->assertFalse(Kernel::shouldTrack(new ServerRequest('GET', 'https://example.test/')));
        $this->assertSame([], Kernel::getTrackingExceptionUris());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testTrackingUsesExactPathsTargetsOrAbsoluteUris(): void {
        Module::registerWithXmlManifestAndDefaultAssets('example@tracking', __DIR__ . '/../test-files/config/tracking');
        $this->assertTrue(Kernel::getTrackingEnabled());
        $this->assertFalse(Kernel::shouldTrack(new ServerRequest('GET', 'https://example.test/health?probe=1')));
        $this->assertTrue(Kernel::shouldTrack(new ServerRequest('GET', 'https://example.test/health/details')));
        $this->assertFalse(Kernel::shouldTrack(new ServerRequest('GET', 'https://example.test/preview?draft=1')));
        $this->assertTrue(Kernel::shouldTrack(new ServerRequest('GET', 'https://example.test/preview?draft=2')));
        $this->assertFalse(Kernel::shouldTrack(new ServerRequest('GET', 'https://example.test/private')));
        $this->assertTrue(Kernel::shouldTrack(new ServerRequest('GET', 'https://other.test/private')));
    }
    
    /** @return iterable<string, array{bool}> */
    public static function sitemapInputs(): iterable {
        yield 'URL object' => [true];
        yield 'URL string' => [false];
    }
    
    #[Test]
    #[RunInSeparateProcess]
    #[DataProvider('sitemapInputs')]
    public function testCurrentSitemapRetainsUrlWithoutResolvingAnAsset(bool $isUrlObject): void {
        $url = FarahUrl::createFromReference('farah://unregistered@sitemap-config/source?lang=de#configuration');
        Kernel::setCurrentSitemap($isUrlObject
            ? $url
            : (string) $url);
        
        $this->assertTrue(Kernel::hasCurrentSitemap());
        $this->assertSame($url, Kernel::getCurrentSitemap());
        $this->assertSame('lang=de', Kernel::getCurrentSitemap()->getQuery());
        $this->assertSame('configuration', Kernel::getCurrentSitemap()->getFragment());
        $this->assertSame($url->getAssetAuthority(), Module::getBaseUrl()->getAssetAuthority());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testCurrentSitemapCanBeCleared(): void {
        Kernel::setCurrentSitemap('farah://unregistered@sitemap-config/source');
        Kernel::clearCurrentSitemap();
        $this->assertFalse(Kernel::hasCurrentSitemap());
        
        Kernel::setCurrentSitemap('farah://unregistered@sitemap-config/source');
        Kernel::setCurrentSitemap(null);
        $this->assertFalse(Kernel::hasCurrentSitemap());
        $this->expectException(ConfigurationRequiredException::class);
        Kernel::getCurrentSitemap();
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testHandleReturnsInternalServerErrorWhenRequestProcessingThrows(): void {
        $request = new ServerRequest('GET', 'https://example.com/');
        $exception = new RuntimeException('Page building failed.');
        
        $requestStrategy = $this->createMock(RequestStrategyInterface::class);
        $requestStrategy->expects($this->once())
            ->method('process')
            ->with($request)
            ->willThrowException($exception);
        
        $responseStrategy = $this->createMock(ResponseStrategyInterface::class);
        $responseStrategy->expects($this->once())
            ->method('process')
            ->with($this->callback(function (ResponseInterface $response) use ($exception): bool {
                $body = (string) $response->getBody();
                $this->assertSame(StatusCode::STATUS_INTERNAL_SERVER_ERROR, $response->getStatusCode());
                $this->assertSame('text/plain; charset=UTF-8', $response->getHeaderLine('content-type'));
                $this->assertStringContainsString((string) $exception, $body);
                return true;
            }));
        
        $response = Kernel::getInstance()->handle($requestStrategy, $responseStrategy, $request);
        
        $this->assertSame(StatusCode::STATUS_INTERNAL_SERVER_ERROR, $response->getStatusCode());
        $this->assertStringContainsString('Page building failed.', (string) $response->getBody());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testHandlePreservesExistingResponse(): void {
        $request = new ServerRequest('GET', 'https://example.com/');
        $expectedResponse = new Response(StatusCode::STATUS_NOT_FOUND);
        
        $requestStrategy = $this->createMock(RequestStrategyInterface::class);
        $requestStrategy->expects($this->once())
            ->method('process')
            ->with($request)
            ->willReturn($expectedResponse);
        
        $responseStrategy = $this->createMock(ResponseStrategyInterface::class);
        $responseStrategy->expects($this->once())
            ->method('process')
            ->with($expectedResponse);
        
        $response = Kernel::getInstance()->handle($requestStrategy, $responseStrategy, $request);
        
        $this->assertSame($expectedResponse, $response);
    }
}
