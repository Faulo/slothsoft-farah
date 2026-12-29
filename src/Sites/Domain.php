<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Sites;

use DOMDocument;
use DOMElement;
use DOMXPath;
use InvalidArgumentException;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Farah\Exception\EmptySitemapException;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\FarahUrl\FarahUrlAuthority;
use Slothsoft\Farah\Http\WebScheme;
use Slothsoft\Farah\Module\Module;
use Slothsoft\Farah\RequestStrategy\LookupPageStrategy;

/**
 * Represents a Farah sitemap domain and resolves page nodes to asset URLs.
 *
 * @author Daniel Schulz
 * @since 2018-02-21
 */
final class Domain {
    public const NS_RUNTIME = 'http://schema.slothsoft.net/farah/runtime-sitemap';
    
    public const CURRENT_SITEMAP = 'farah://slothsoft@farah/current-sitemap';
    
    public static function createWithDefaultSitemap(string $scheme = WebScheme::HTTP): Domain {
        // Keep validating the parameter for backward compatibility. The current
        // request scheme is resolved by the current-sitemap parameter filter.
        WebScheme::normalize($scheme);
        $url = FarahUrl::createFromReference(self::CURRENT_SITEMAP);
        return new self(Module::resolveToDOMWriter($url)->toDocument());
    }
    
    // tags
    public const TAG_SITEMAP = 'sitemap';
    
    public const TAG_DOMAIN = 'domain';
    
    public const TAG_PAGE = 'page';
    
    public const TAG_FILE = 'file';
    
    public const TAG_INCLUDE_PAGES = 'include-pages';
    
    // attributes
    public const ATTR_NAME = 'name';
    
    public const ATTR_REFERENCE = 'ref';
    
    public const ATTR_CURRENT_PAGE = 'current';
    
    public const ATTR_REDIRECT = 'redirect';
    
    public const ATTR_URI = 'uri';
    
    private readonly DOMDocument $document;
    
    private readonly DOMXPath $xpath;
    
    public function __construct(DOMDocument $document) {
        $this->document = $document;
        $this->xpath = DOMHelper::loadXPath($this->document, DOMHelper::XPATH_SLOTHSOFT | DOMHelper::XPATH_PHP);
        $this->xpath->registerNamespace('sfr', self::NS_RUNTIME);
    }
    
    public function getDocument(): DOMDocument {
        return $this->document;
    }
    
    public function getXPath(): DOMXPath {
        return $this->xpath;
    }
    
    public function getDomainNode(): DOMElement {
        return $this->document->documentElement ?? throw new EmptySitemapException($this->document->documentURI ?? '');
    }
    
    public function getCurrentPageNode(): ?DOMElement {
        $currentNodes = $this->xpath->evaluate('//*[@current]');
        return $currentNodes->length
            ? $currentNodes->item(0)
            : null;
    }
    
    public function setCurrentPageNode(DOMElement $pageNode): void {
        if ($pageNode->ownerDocument !== $this->document) {
            throw new InvalidArgumentException('The current page node must belong to this domain.');
        }
        
        $this->clearCurrentPageNode();
        $pageNode->setAttribute(self::ATTR_CURRENT_PAGE, '1');
    }
    
    public function clearCurrentPageNode(): void {
        while ($node = $this->getCurrentPageNode()) {
            $node->removeAttribute(self::ATTR_CURRENT_PAGE);
        }
    }
    
    /**
     *
     * @deprecated
     */
    public function lookupPageNode(string $path, ?DOMElement $contextNode = null): DOMElement {
        return (new LookupPageStrategy($this))->lookupPageNode($path, $contextNode);
    }
    
    /** @param array<array-key, mixed> $args */
    public function lookupAssetUrl(DOMElement $dataNode, array $args = []): FarahUrl {
        $vendorName = $this->findVendorName($dataNode);
        $moduleName = $this->findModuleName($dataNode);
        $args += $this->findParameters($dataNode);
        $ref = $dataNode->getAttribute('ref');
        
        $context = FarahUrl::createFromComponents(FarahUrlAuthority::createFromVendorAndModule($vendorName, $moduleName));
        $url = FarahUrl::createFromReference($ref, $context);
        return $url->withAdditionalQueryArguments(FarahUrlArguments::createFromValueList($args), overwriteExisting: false);
    }
    
    private function findModuleName(DOMElement $node): string {
        return $this->xpath->evaluate('string(ancestor-or-self::*[@module][1]/@module)', $node);
    }
    
    private function findVendorName(DOMElement $node): string {
        return $this->xpath->evaluate('string(ancestor-or-self::*[@vendor][1]/@vendor)', $node);
    }
    
    /** @return array<array-key, string> */
    private function findParameters(DOMElement $node): array {
        $ret = [];
        foreach ($this->xpath->evaluate('ancestor-or-self::*/sfm:param', $node) as $paramNode) {
            $ret[$paramNode->getAttribute('name')] = $paramNode->getAttribute('value');
        }
        return $ret;
    }
}
