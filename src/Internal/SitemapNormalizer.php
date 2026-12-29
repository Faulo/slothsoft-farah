<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use DOMDocument;
use DOMException;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Farah\Exception\EmptySitemapException;

/**
 * Selects the normalizer for the source configuration's namespace and version.
 *
 * @internal
 */
final readonly class SitemapNormalizer {
    /** @throws DOMException */
    public function normalize(DOMDocument $source, string $scheme): DOMDocument {
        $root = $source->documentElement;
        if ($root === null) {
            throw new EmptySitemapException($source->documentURI ?? '');
        }
        if ($root->namespaceURI === DOMHelper::NS_FARAH_SITES && $root->getAttribute('version') === '2.0') {
            return (new RuntimeSitemapNormalizer())->normalize($source, $scheme);
        }
        return (new LegacySitemapNormalizer())->normalize($source, $scheme);
    }
}
