<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\Sanitizer;

use BackedEnum;
use InvalidArgumentException;
use ReflectionEnum;
use Slothsoft\Core\IO\Sanitizer\SanitizerInterface;
use Slothsoft\Core\IO\Sanitizer\TokenSanitizer;

/**
 * Resolves list entries or whitespace-separated tokens to enum cases.
 *
 * @template T of BackedEnum
 */
final readonly class EnumListSanitizer implements SanitizerInterface {
    
    private TokenSanitizer $tokenizer;
    
    private bool $integerBacked;
    
    /**
     * @param class-string<T> $enumClass
     * @param list<T>|null $allowedCases
     */
    public function __construct(private string $enumClass, private ?array $allowedCases = null) {
        $backingType = (new ReflectionEnum($enumClass))->getBackingType();
        if ($backingType === null) {
            throw new InvalidArgumentException('EnumListSanitizer requires a backed enum.');
        }
        
        $this->integerBacked = $backingType->getName() === 'int';
        $this->tokenizer = new TokenSanitizer();
    }
    
    /** @return list<T> */
    public function apply(mixed $value): array {
        $cases = [];
        foreach ($this->tokenizer->apply($value) as $token) {
            $case = $this->resolveCase($token);
            if ($case !== null && ($this->allowedCases === null || in_array($case, $this->allowedCases, true))) {
                $cases[] = $case;
            }
        }
        return $cases;
    }
    
    /** @return list<T> */
    public function getDefault(): array {
        return [];
    }
    
    /** @return T|null */
    private function resolveCase(mixed $token): ?BackedEnum {
        $enumClass = $this->enumClass;
        if ($token instanceof $enumClass) {
            return $token;
        }
        
        if ($this->integerBacked) {
            $token = is_string($token) ? filter_var($token, FILTER_VALIDATE_INT) : $token;
            return is_int($token) ? $enumClass::tryFrom($token) : null;
        }
        
        return is_string($token) ? $enumClass::tryFrom($token) : null;
    }
}
