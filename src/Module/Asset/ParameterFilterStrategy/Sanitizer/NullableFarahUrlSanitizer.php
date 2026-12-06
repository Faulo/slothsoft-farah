<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\Sanitizer;

use InvalidArgumentException;
use Slothsoft\Core\IO\Sanitizer\SanitizerInterface;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Module;

/** Parses Farah asset references relative to a base URL and supplies a fallback. */
final class NullableFarahUrlSanitizer implements SanitizerInterface {
    
    private ?FarahUrl $sanitizedDefault = null;
    
    public function __construct(private readonly FarahUrl|string|null $default = null, readonly FarahUrl|null $baseUrl = null) {
    }
    
    public function apply(mixed $value): ?FarahUrl {
        return $this->applyOrNull($value) ?? $this->getDefault();
    }
    
    public function getDefault(): ?FarahUrl {
        return $this->sanitizedDefault ??= $this->applyOrNull($this->default);
    }
    
    private function applyOrNull(mixed $value): ?FarahUrl {
        if ($value instanceof FarahUrl) {
            return $value;
        }
        
        if ($value === null || is_array($value) || (is_object($value) && ! method_exists($value, '__toString'))) {
            return null;
        }
        
        try {
            return FarahUrl::createFromReference((string) $value, $this->getBaseUrl());
        } catch (InvalidArgumentException) {
            return null;
        }
    }
    
    private function getBaseUrl(): FarahUrl {
        return $this->baseUrl ?? Module::getBaseUrl();
    }
}
