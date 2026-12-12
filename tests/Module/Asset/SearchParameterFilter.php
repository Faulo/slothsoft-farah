<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset;

use Slothsoft\Core\IO\Sanitizer\ArraySanitizer;
use Slothsoft\Core\IO\Sanitizer\FloatSanitizer;
use Slothsoft\Core\IO\Sanitizer\NullableFloatSanitizer;
use Slothsoft\Core\IO\Sanitizer\SanitizerInterface;
use Slothsoft\Core\IO\Sanitizer\StringSanitizer;
use Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\AbstractMapParameterFilter;
use Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\Sanitizer\EnumListSanitizer;
use Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\Sanitizer\EnumSanitizer;

final class SearchParameterFilter extends AbstractMapParameterFilter {
    
    protected function createValueSanitizers(): array {
        return [
            'search-mode' => new EnumSanitizer(ESearchMode::Names),
            'weight' => new FloatSanitizer(),
            'label' => new class implements SanitizerInterface {
                public function apply(mixed $value): ?string {
                    return is_string($value) && $value !== '' ? $value : null;
                }
                
                public function getDefault(): ?string {
                    return null;
                }
            },
            'query' => new ArraySanitizer(fields: [
                'search' => new ArraySanitizer(fields: [
                    'name' => new StringSanitizer(),
                    'price_gt' => new NullableFloatSanitizer(),
                    'modes' => new EnumListSanitizer(ESearchMode::class)
                ])
            ])
        ];
    }
    
    public function bindArguments(array $sanitized): SearchAssetArguments {
        return new SearchAssetArguments($sanitized['search-mode'], $sanitized['weight'], $sanitized['label'], $sanitized['query']);
    }
}
