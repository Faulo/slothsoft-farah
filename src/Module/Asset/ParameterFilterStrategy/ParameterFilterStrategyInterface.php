<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ParameterFilterStrategy;

use Slothsoft\Core\IO\Sanitizer\SanitizerInterface;
use Slothsoft\Farah\Module\Asset\AssetArgumentsInterface;

interface ParameterFilterStrategyInterface {
    
    public function isAllowedName(string $name): bool;
    
    /**
     * Sanitizers define executable identity. Their non-null scalar and object
     * results must round-trip through the canonical query to equivalent native
     * values, including resolved defaults and recursively sanitized array fields.
     * Sanitizers own the interpretation of empty query values.
     * Missing parameters are passed to apply() as null.
     *
     * Supported values are scalars, Stringable objects, backed enum cases, and
     * arrays of supported values. Farah encodes enum backing values explicitly.
     * Null values encode as empty strings; empty arrays have no query encoding.
     *
     * @return iterable<string, SanitizerInterface>
     */
    public function getValueSanitizers(): iterable;
    
    /**
     * Construct the DTO from normalized native values, without further sanitization
     * or contextual defaults. Called only when the canonical query is not cached.
     *
     * @param array<array-key, mixed> $sanitized
     */
    public function bindArguments(array $sanitized): AssetArgumentsInterface;
}

