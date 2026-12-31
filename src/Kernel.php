<?php
declare(strict_types = 1);

namespace Slothsoft\Farah;

use GuzzleHttp\Psr7\Uri;
use InvalidArgumentException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UriInterface;
use ReflectionClass;
use Slothsoft\Core\Configuration\ConfigurationField;
use Slothsoft\Core\Configuration\ConfigurationRequiredException;
use Slothsoft\Farah\Configuration\FarahUrlConfigurationField;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Http\MessageFactory;
use Slothsoft\Farah\Http\StatusCode;
use Slothsoft\Farah\Module\Module;
use Slothsoft\Farah\RequestStrategy\RequestStrategyInterface;
use Slothsoft\Farah\ResponseStrategy\ResponseStrategyInterface;
use Slothsoft\Farah\Sites\Domain;
use Slothsoft\Farah\Tracking\Manager;
use Slothsoft\Farah\Translation\LanguageResolver;
use Throwable;

/**
 * Coordinates Farah request strategies, response strategies, current request state, and optional tracking.
 *
 * @author Daniel Schulz
 * @since 2017-12-28
 */
final class Kernel {
    
    public static function getInstance(): self {
        static $instance;
        if ($instance === null) {
            $instance = new self();
        }
        return $instance;
    }
    
    private ?FarahUrl $sitemapOverride = null;
    
    private static function currentSitemap(): ?FarahUrl {
        $override = self::getInstance()->sitemapOverride;
        if ($override !== null) {
            return $override;
        }
        $url = Module::getConfig('slothsoft.farah.routing.sitemap');
        return $url === null
            ? null
            : FarahUrl::createFromReference($url);
    }
    
    public static function setCurrentSitemap(FarahUrl|string|null $url): void {
        self::getInstance()->sitemapOverride = is_string($url)
            ? FarahUrl::createFromReference($url)
            : $url;
    }
    
    public static function getCurrentSitemap(): FarahUrl {
        return self::currentSitemap() ?? throw new ConfigurationRequiredException('Configure slothsoft.farah.routing.sitemap or call Kernel::setCurrentSitemap().');
    }
    
    public static function hasCurrentSitemap(): bool {
        return self::currentSitemap() !== null;
    }
    
    public static function clearCurrentSitemap(): void {
        self::setCurrentSitemap(null);
    }
    
    /** The configured sitemap's domain with the current web scheme, defaulting to HTTPS. */
    public static function getPublicOrigin(): UriInterface {
        // Require an explicit sitemap before /current-sitemap can supply its localhost fallback.
        self::getCurrentSitemap();
        $domain = Domain::createWithDefaultSitemap()->getDomainNode();
        if ($domain->getAttribute(Domain::ATTR_NAME) === '') {
            throw new ConfigurationRequiredException('Configure a domain name in the current sitemap.');
        }
        $url = new Uri($domain->getAttribute('url'));
        return Uri::fromParts([
            'scheme' => $url->getScheme(),
            'host' => $url->getHost()
        ]);
    }
    
    /** Build an absolute HTTP(S) link without resolving the target asset. */
    public static function createPublicAssetUrl(FarahUrl $url): UriInterface {
        if ($url->getFragment() !== '') {
            throw new InvalidArgumentException('HTTP requests cannot select a Farah stream using a URL fragment.');
        }
        $href = $url->toAssetHref();
        return self::getPublicOrigin()->withPath($href->getPath())->withQuery($href->getQuery());
    }
    
    private static function currentPage(): FarahUrlConfigurationField {
        static $field;
        if ($field === null) {
            $field = new FarahUrlConfigurationField();
        }
        return $field;
    }
    
    public static function setCurrentPage(FarahUrl|string|null $url): void {
        self::currentPage()->setValue($url);
    }
    
    public static function getCurrentPage(): FarahUrl {
        return self::currentPage()->getValue();
    }
    
    public static function hasCurrentPage(): bool {
        return self::currentPage()->hasValue();
    }
    
    public static function clearCurrentPage(): void {
        self::currentPage()->setValue(null);
    }
    
    private static function currentRequest(): ConfigurationField {
        static $field;
        if ($field === null) {
            $field = new ConfigurationField();
        }
        return $field;
    }
    
    public static function setCurrentRequest(ServerRequestInterface $request): void {
        if (self::currentRequest()->hasValue() && self::getCurrentRequest() === $request) {
            return;
        }
        $kernel = self::getInstance();
        $previous = $kernel->requestDictionary;
        self::currentRequest()->setValue($request);
        if ($previous !== null) {
            $kernel->requestDictionary = null;
            if ($previous->getLang() !== self::getRequestDictionary()->getLang()) {
                Module::clearAllCachedAssets();
            }
        }
    }
    
    private ?Dictionary $requestDictionary = null;
    
    /** @internal */
    public static function getRequestDictionary(): Dictionary {
        $kernel = self::getInstance();
        return $kernel->requestDictionary ??= new Dictionary(LanguageResolver::resolve(
            Module::getConfig('slothsoft.farah.translation.supportedLanguages'),
            self::currentRequest()->hasValue()
                ? self::getCurrentRequest()
                : null
        ));
    }
    
    public static function getCurrentRequest(): ServerRequestInterface {
        return self::currentRequest()->getValue();
    }
    
    public static function getTrackingEnabled(): bool {
        return Module::getConfig('slothsoft.farah.tracking.enabled');
    }
    
    /** @return list<string> */
    public static function getTrackingExceptionUris(): array {
        return Module::getConfig('slothsoft.farah.tracking.exceptionUris');
    }
    
    public static function shouldTrack(ServerRequestInterface $request): bool {
        if (! self::getTrackingEnabled()) {
            return false;
        }
        $exceptions = self::getTrackingExceptionUris();
        $uri = $request->getUri();
        return ! in_array($uri->getPath(), $exceptions, true)
            && ! in_array($request->getRequestTarget(), $exceptions, true)
            && ! in_array((string) $uri, $exceptions, true);
    }
    
    public function handle(RequestStrategyInterface $requestStrategy, ResponseStrategyInterface $responseStrategy, ServerRequestInterface $request): ResponseInterface {
        self::setCurrentRequest($request);
        
        try {
            $response = $requestStrategy->process($request);
            if (self::shouldTrack($request)) {
                $this->track((new ReflectionClass($requestStrategy))->getShortName(), $request, $response);
            }
        } catch (Throwable $exception) {
            $statusCode = StatusCode::STATUS_INTERNAL_SERVER_ERROR;
            $body = MessageFactory::createStreamFromContents(StatusCode::getMessage($statusCode, (string) $exception) . PHP_EOL);
            $response = MessageFactory::createServerResponse($statusCode, [
                'content-type' => 'text/plain; charset=UTF-8',
                'content-length' => (string) $body->getSize()
            ], $body);
        }
        $responseStrategy->process($response);
        return $response;
    }
    
    private function track(string $strategy, ServerRequestInterface $request, ResponseInterface $response): void {
        $env = $request->getServerParams();
        
        // request parameters
        $env['RESPONSE_STRATEGY'] = $strategy;
        
        // response parameters
        $env['RESPONSE_STATUS'] = $response->getStatusCode();
        $env['RESPONSE_TYPE'] = $response->getHeaderLine('content-type');
        $env['RESPONSE_ENCODING'] = $response->getHeaderLine('content-encoding');
        $env['RESPONSE_LANGUAGE'] = $response->getHeaderLine('content-language');
        
        // environment parameters
        $env['RESPONSE_TIME'] = get_execution_time();
        $env['RESPONSE_MEMORY'] = sprintf('%.2f', memory_get_peak_usage() / 1048576);
        
        Manager::track($env);
    }
}

