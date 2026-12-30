<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\RequestStrategy;

use DOMElement;
use Psr\Http\Message\ServerRequestInterface;
use Slothsoft\Farah\Exception\HttpStatusException;
use Slothsoft\Farah\Exception\PageNotFoundException;
use Slothsoft\Farah\Exception\PageRedirectionException;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Http\StatusCode;
use Slothsoft\Farah\Kernel;
use Slothsoft\Farah\Module\Module;
use Slothsoft\Farah\Sites\Domain;

/**
 * Request strategy that resolves a sitemap page request to its target Farah asset URL.
 *
 * @author Daniel Schulz
 * @since 2018-04-17
 */
final class LookupPageStrategy extends RequestStrategyBase {
    
    private readonly ?Domain $domain;
    
    private readonly ?FarahUrlStreamIdentifier $defaultStream;
    
    public function __construct(?Domain $domain = null, ?FarahUrlStreamIdentifier $defaultStream = null) {
        $this->domain = $domain;
        $this->defaultStream = $defaultStream;
    }
    
    public function createUrl(ServerRequestInterface $request): FarahUrl {
        Kernel::setCurrentRequest($request);
        $domain = $this->domain ?? Domain::createWithDefaultSitemap();
        $uri = $request->getUri();
        $body = $request->getParsedBody();
        $params = $request->getQueryParams();
        
        if (is_array($body)) {
            $args = $body + $params;
        } else {
            $args = $params;
        }
        
        try {
            $path = urldecode($uri->getPath());
            $pageNode = $this->resolvePageNode($domain, $path);
        } catch (PageRedirectionException $e) {
            $url = $e->getTargetPath();
            if (count($args)) {
                $url .= '?' . http_build_query($args);
            }
            throw new HttpStatusException($e->getMessage(), StatusCode::STATUS_PERMANENT_REDIRECT, $e, [
                'location' => $url
            ]);
        } catch (PageNotFoundException $e) {
            throw new HttpStatusException($e->getMessage(), StatusCode::STATUS_GONE, $e);
        }
        
        $domain->setCurrentPageNode($pageNode);
        
        if (! $pageNode->hasAttribute(Domain::ATTR_REFERENCE)) {
            throw new HttpStatusException("The URL $uri does not contain an asset.\n{$domain->getDocument()->saveXML($pageNode)}", StatusCode::STATUS_NOT_IMPLEMENTED);
        }
        
        $url = $domain->lookupAssetUrl($pageNode, $args);
        if ($url->getStreamIdentifier() !== FarahUrlStreamIdentifier::createEmpty()) {
            return $url;
        }
        if ($this->defaultStream !== null) {
            return $url->withStreamIdentifier($this->defaultStream);
        }
        $stream = Module::getConfig('slothsoft.farah.routing.defaultPageStream');
        return $stream === null
            ? $url
            : $url->withStreamIdentifier(FarahUrlStreamIdentifier::createFromString($stream));
    }
    
    public function lookupPageNode(string $path, ?DOMElement $contextNode = null): DOMElement {
        return $this->resolvePageNode($this->domain ?? Domain::createWithDefaultSitemap(), $path, $contextNode);
    }
    
    private function resolvePageNode(Domain $domain, string $path, ?DOMElement $contextNode = null): DOMElement {
        if ($path === '') {
            $path = '/';
        }
        
        if ($contextNode === null or $path[0] === '/') {
            $contextNode = $domain->getDomainNode();
        }
        
        foreach (explode('/', strtolower($path)) as $segment) {
            switch ($segment) {
                case '':
                case '.':
                    break;
                case '..':
                    $parent = $contextNode->parentNode;
                    if ($parent instanceof DOMElement) {
                        $contextNode = $parent;
                    }
                    break;
                default:
                    foreach ($contextNode->childNodes as $node) {
                        if (! ($node instanceof DOMElement)) {
                            continue;
                        }
                        
                        switch ($node->localName) {
                            case Domain::TAG_PAGE:
                            case Domain::TAG_FILE:
                                $pageName = strtolower((string) $node->getAttribute(Domain::ATTR_NAME));
                                if ($pageName === $segment) {
                                    $contextNode = $node;
                                    break 3;
                                }
                                
                                break;
                        }
                    }
                    
                    throw new PageNotFoundException($path);
            }
        }
        
        if ($contextNode->hasAttribute(Domain::ATTR_REDIRECT)) {
            $redirectPath = $contextNode->getAttribute(Domain::ATTR_REDIRECT);
            $host = parse_url($redirectPath, PHP_URL_HOST);
            if ($host) {
                throw new PageRedirectionException($redirectPath);
            }
            $redirectNode = $this->resolvePageNode($domain, $redirectPath, $contextNode);
            throw new PageRedirectionException($redirectNode->getAttribute(Domain::ATTR_URI));
        }
        
        if ($contextNode->getAttribute(Domain::ATTR_URI) !== $path) {
            throw new PageRedirectionException($contextNode->getAttribute(Domain::ATTR_URI));
        }
        
        return $contextNode;
    }
}
