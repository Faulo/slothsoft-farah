<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\API\RequestStrategy;

use DOMDocument;
use GuzzleHttp\Psr7\ServerRequest;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Slothsoft\Farah\Exception\HttpDownloadExecutableException;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Executable\Executable;
use Slothsoft\Farah\Module\Module;
use Slothsoft\Farah\Module\Result\Result;
use Slothsoft\Farah\RequestStrategy\DownloadArchiveArguments;
use Slothsoft\Farah\RequestStrategy\DownloadArchiveBuilder;
use Slothsoft\Farah\RequestStrategy\LookupPageStrategy;
use Slothsoft\Farah\Sites\Domain;

/**
 * HttpDownloadResponseTest
 *
 * Executable examples of using download exceptions to escape page rendering.
 *
 * @see Executable
 * @see LookupPageStrategy
 * @see \Slothsoft\Farah\Exception\HttpDownloadException
 *
 * @internal
 */
final class HttpDownloadResponseTest extends TestCase {
    /**
     * @noinspection HttpUrlsUsage
     * @param array<string, string> $parameters
     */
    private function request(array $parameters, string $method = 'GET'): ResponseInterface {
        Module::registerWithXmlManifestAndDefaultAssets('test@http-downloads', dirname(__DIR__, 3) . '/test-files/http-downloads');
        $document = new DOMDocument();
        $document->loadXML('<domain xmlns="http://schema.slothsoft.net/farah/sitemap" name="localhost" vendor="test" module="http-downloads" ref="/page" uri="/" version="1.1" />');
        $request = (new ServerRequest($method, 'http://localhost/'))->withQueryParams($parameters);
        return (new LookupPageStrategy(new Domain($document), FarahUrlStreamIdentifier::createHtml()))->process($request);
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testOrdinaryArchiveRequestRendersTheEnclosingPage(): void {
        $response = $this->request([]);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('text/html; charset=UTF-8', $response->getHeaderLine('Content-Type'));
        $this->assertStringStartsWith('inline;', $response->getHeaderLine('Content-Disposition'));
        $body = (string) $response->getBody();
        $this->assertStringContainsString('outer-layout', $body);
        $this->assertStringContainsString('Archive listing', $body);
        $this->assertStringContainsString('archive.bin', $body);
    }
    
    /** @throws \Exception */
    #[Test]
    #[RunInSeparateProcess]
    public function testResultBuildersRetainTheirOwnTypedArguments(): void {
        Module::registerWithXmlManifestAndDefaultAssets('test@http-downloads', dirname(__DIR__, 3) . '/test-files/http-downloads');
        $asset = Module::resolveToAsset(FarahUrl::createFromReference('farah://test@http-downloads/archive'));
        $builder = new DownloadArchiveBuilder();
        $args = FarahUrlArguments::createFromQuery('stage=asset&action=');
        $download = $builder->buildExecutableStrategies($asset, $args, new DownloadArchiveArguments('result', 'show'));
        $listing = $builder->buildExecutableStrategies($asset, $args, new DownloadArchiveArguments('asset', ''));
        $this->assertNotSame($download->resultBuilder, $listing->resultBuilder);
        
        $type = FarahUrlStreamIdentifier::createEmpty();
        $context = new Executable($asset, $args, $listing);
        $result = new Result($context, $type, $listing->resultBuilder->buildResultStrategies($context, $type));
        $this->assertStringContainsString('archive.bin', $result->lookupStringWriter()->toString());
        
        $this->expectException(HttpDownloadExecutableException::class);
        $download->resultBuilder->buildResultStrategies($context, $type);
    }
    
    #[Test]
    #[DataProvider('downloadProvider')]
    #[RunInSeparateProcess]
    public function testSelectedFileBypassesTheEnclosingPage(string $stage, string $action, string $method): void {
        $response = $this->request(['stage' => $stage, 'action' => $action], $method);
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('application/octet-stream; charset=UTF-8', $response->getHeaderLine('Content-Type'));
        $disposition = $action === 'show'
            ? 'inline'
            : 'attachment';
        $this->assertSame("$disposition; filename=\"archive.bin\"; filename*=UTF-8''archive.bin", $response->getHeaderLine('Content-Disposition'));
        $payload = "\0\xffarchive\n";
        $this->assertSame((string) strlen($payload), $response->getHeaderLine('Content-Length'));
        $this->assertSame($method === 'HEAD'
            ? ''
            : $payload, (string) $response->getBody());
        if ($stage === 'direct' && $method === 'GET') {
            $this->assertNotNull(DownloadArchiveBuilder::$selectedResult);
            $this->assertSame(DownloadArchiveBuilder::$selectedResult->lookupStreamWriter()->toStream(), $response->getBody());
        }
    }
    
    /**
     * @return iterable<array{0: string, 1: string, 2: string}>
     */
    public static function downloadProvider(): iterable {
        foreach (['asset', 'asset-from-result', 'result', 'direct'] as $stage) {
            foreach (['download', 'show'] as $action) {
                foreach (['GET', 'HEAD'] as $method) {
                    yield "$stage / $action / $method" => [$stage, $action, $method];
                }
            }
        }
    }
}
