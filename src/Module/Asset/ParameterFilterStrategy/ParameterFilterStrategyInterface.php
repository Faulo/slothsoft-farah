<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ParameterFilterStrategy;

use Slothsoft\Core\IO\Sanitizer\SanitizerInterface;
use Slothsoft\Farah\Module\Asset\AssetArgumentsInterface;

/**
 * Filters asset parameter names, sanitizes values, and binds typed arguments.
 */
interface ParameterFilterStrategyInterface {
    
    /**
     * Report whether the asset accepts a parameter with the supplied name.
     */
    public function isAllowedName(string $name): bool;
    
    /**
     * Yield sanitizers keyed by the parameter names they normalize.
     *
     * Sanitizer results define executable identity through their canonical query
     * encoding, including resolved defaults and recursively sanitized array fields.
     * Sanitizers must accept that encoding on subsequent lookups; values with the
     * same encoding share an executable. Float encoding uses PHP's runtime precision.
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
     * Package sanitized native values into the typed arguments consumed by the executable builder.
     *
     * Construct the DTO from normalized native values, without further sanitization
     * or contextual defaults. Called only when the canonical query is not cached.
     *
     * @param array<array-key, mixed> $sanitized
     */
    public function bindArguments(array $sanitized): AssetArgumentsInterface;
}

