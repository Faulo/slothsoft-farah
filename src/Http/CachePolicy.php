<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Http;

use Slothsoft\Farah\Module\Module;
use UnexpectedValueException;

/** @internal */
final class CachePolicy {
    public static function maxAge(string $mimeType): int {
        $cache = Module::getConfig('slothsoft.farah.http.cache');
        $age = $cache['defaultMaxAge'];
        $prefixes = $cache['maxAgeByMimeType'];
        if (! is_array($prefixes)) {
            throw new UnexpectedValueException('Expected a MIME prefix mapping in slothsoft.farah.http.cache.maxAgeByMimeType.');
        }
        
        // Match the longest prefix regardless of the order in which modules supplied their settings.
        $length = 0;
        foreach ($prefixes as $prefix => $seconds) {
            if (! is_string($prefix) || $prefix === '') {
                throw new UnexpectedValueException('Expected non-empty MIME prefixes in slothsoft.farah.http.cache.maxAgeByMimeType.');
            }
            if (strlen($prefix) > $length && str_starts_with($mimeType, $prefix)) {
                $age = $seconds;
                $length = strlen($prefix);
            }
        }
        if (! is_int($age) || $age < 0) {
            throw new UnexpectedValueException("Expected a non-negative max-age for $mimeType in slothsoft.farah.http.cache.");
        }
        return $age;
    }
}
