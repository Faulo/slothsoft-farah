<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use DOMDocument;
use DOMElement;
use DOMException;
use LogicException;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Farah\Exception\EmptySitemapException;
use Slothsoft\Farah\Module\Module;
use Slothsoft\Farah\Sites\Domain;

/**
 * Emits runtime sitemap XML from v2 configuration.
 *
 * @internal
 */
final readonly class RuntimeSitemapNormalizer {
    private const PAGE_ATTRIBUTES = [
        'name' => true,
        'title' => true,
        'ref' => true,
        'redirect' => true,
        'ext' => true,
        'vendor' => true,
        'module' => true,
        'status-active' => true,
        'status-public' => true,
        'current' => true,
        'xml:lang' => true
    ];
    
    private const PARAM_ATTRIBUTES = [
        'name' => true,
        'value' => true,
        'scope' => true,
        'type' => true,
        'executable-builder' => true,
        'path-resolver' => true,
        'reference-resolver' => true,
        'parameter-filter' => true,
        'parameter-supplier' => true,
        'instruction' => true
    ];
    
    private const ATTRIBUTE_ESCAPES = [
        '&' => '&amp;',
        '<' => '&lt;',
        '>' => '&gt;',
        '"' => '&quot;',
        "\r" => '&#13;',
        "\n" => '&#10;',
        "\t" => '&#9;'
    ];
    
    /** @throws DOMException */
    public function normalize(DOMDocument $source, string $scheme): DOMDocument {
        // Includes need an owned tree for inherited vendor/module/parameter
        // lookup. Most configurations can be read directly without cloning.
        if ($source->getElementsByTagNameNS(DOMHelper::NS_FARAH_SITES, 'include-pages')->item(0) !== null) {
            $source = clone $source;
            $this->expandIncludes($source);
        }
        $root = $source->documentElement;
        if ($root === null) {
            throw new EmptySitemapException($source->documentURI ?? '');
        }
        $xml = '<?xml version="' . ($source->xmlVersion ?? '1.0') . '" encoding="UTF-8"?>';
        $this->appendRuntimeElement($root, '', $scheme . '://' . $root->getAttribute('name'), $xml, true);
        $document = new DOMDocument();
        if (! $document->loadXML($xml, LIBXML_NONET)) {
            throw new LogicException('Failed to parse the generated runtime sitemap.');
        }
        $document->encoding = $source->encoding ?? 'UTF-8';
        $document->documentURI = $source->documentURI;
        $document->formatOutput = $source->formatOutput;
        $document->preserveWhiteSpace = $source->preserveWhiteSpace;
        return $document;
    }
    
    /** @throws DOMException */
    private function appendRuntimeElement(DOMElement $source, string $parentUri, string $baseUrl, string &$xml, bool $isRoot = false): void {
        $namespace = $source->namespaceURI;
        $localName = $source->localName;
        $isParameter = $namespace === DOMHelper::NS_FARAH_MODULE && $localName === 'param';
        if (! $isRoot && ! $isParameter && ($namespace !== DOMHelper::NS_FARAH_SITES || ($localName !== Domain::TAG_PAGE && $localName !== Domain::TAG_FILE))) {
            return;
        }
        $name = $isRoot
            ? Domain::TAG_DOMAIN
            : ($isParameter
                ? 'sfm:param'
                : $localName);
        $xml .= '<' . $name;
        if ($isRoot) {
            $xml .= ' xmlns="' . Domain::NS_RUNTIME . '" xmlns:sfm="' . DOMHelper::NS_FARAH_MODULE . '" version="1.0"';
        }
        $attributes = $isParameter
            ? self::PARAM_ATTRIBUTES
            : self::PAGE_ATTRIBUTES;
        // Exact XML names exclude foreign qualified attributes automatically.
        foreach ($source->attributes as $attribute) {
            $attributeName = $attribute->nodeName;
            if (isset($attributes[$attributeName])) {
                $xml .= ' ' . $attributeName . '="' . strtr($attribute->value, self::ATTRIBUTE_ESCAPES) . '"';
            }
        }
        if ($isParameter) {
            $xml .= '/>';
            return;
        }
        $uri = $isRoot
            ? '/'
            : ($source->hasAttribute('ext')
                ? $source->getAttribute('ext')
                : $parentUri . $source->getAttribute('name') . ($localName === Domain::TAG_PAGE
                    ? '/'
                    : ''));
        if (! $source->hasAttribute('title')) {
            $xml .= ' title="' . strtr($source->getAttribute('name'), self::ATTRIBUTE_ESCAPES) . '"';
        }
        $xml .= ' uri="' . strtr($uri, self::ATTRIBUTE_ESCAPES) . '" url="' . strtr($baseUrl . $uri, self::ATTRIBUTE_ESCAPES) . '"';
        $child = $source->firstElementChild;
        if ($child === null) {
            $xml .= '/>';
            return;
        }
        $xml .= '>';
        do {
            $this->appendRuntimeElement($child, $uri, $baseUrl, $xml);
            $child = $child->nextElementSibling;
        } while ($child !== null);
        $xml .= '</' . $name . '>';
    }
    
    /** @throws DOMException */
    private function expandIncludes(DOMDocument $document): void {
        $xpath = DOMHelper::loadXPath($document, DOMHelper::XPATH_SLOTHSOFT);
        $domain = null;
        while ($nodes = $xpath->query('//sfs:include-pages') and $nodes->length) {
            $domain ??= new Domain($document);
            foreach ($nodes as $node) {
                if (! $node instanceof DOMElement) {
                    throw new LogicException('Expected a sitemap include element.');
                }
                $result = Module::resolveToDOMWriter($domain->lookupAssetUrl($node));
                $includedRoot = $result->toElement($document);
                $fragment = $document->createDocumentFragment();
                // Keep the imported root alive while transferring its children.
                foreach ([...$includedRoot->childNodes] as $child) {
                    $fragment->appendChild($child);
                }
                $node->parentNode?->replaceChild($fragment, $node);
            }
        }
    }
    
}


