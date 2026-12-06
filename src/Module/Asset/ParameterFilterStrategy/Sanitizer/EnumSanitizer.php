<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\Sanitizer;

use BackedEnum;
use InvalidArgumentException;
use Slothsoft\Core\IO\Sanitizer\SanitizerInterface;

/**
 * @template T of BackedEnum
 */
final readonly class EnumSanitizer implements SanitizerInterface {
    
    /** @param T $default */
    public function __construct(private BackedEnum $default) {
        if (! is_string($default->value)) {
            throw new InvalidArgumentException('EnumSanitizer requires a string-backed enum case.');
        }
    }
    
    /** @return T */
    public function apply(mixed $value): BackedEnum {
        if (! is_string($value) || $value === '') {
            return $this->default;
        }
        
        return $this->default::tryFrom($value) ?? $this->default;
    }
    
    /** @return T */
    public function getDefault(): BackedEnum {
        return $this->default;
    }
}
