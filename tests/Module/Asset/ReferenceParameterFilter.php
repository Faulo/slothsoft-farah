<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset;

use Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\AbstractMapParameterFilter;
use Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\Sanitizer\NullableFarahUrlSanitizer;

final class ReferenceParameterFilter extends AbstractMapParameterFilter {
    
    protected function createValueSanitizers(): array {
        return ['source' => new NullableFarahUrlSanitizer('default-sets')];
    }
}
