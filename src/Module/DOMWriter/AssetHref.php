<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\DOMWriter;

use GuzzleHttp\Psr7\Uri;
use Slothsoft\Farah\FarahUrl\FarahUrl;

/** @internal */
final class AssetHref {
    
    public static function fromUrl(FarahUrl $url): string {
        return (string) Uri::fromParts([
            'path' => sprintf('/%s@%s%s', $url->getUserInfo(), $url->getHost(), $url->getPath()),
            'query' => $url->getQuery(),
            'fragment' => $url->getFragment()
        ]);
    }
}
