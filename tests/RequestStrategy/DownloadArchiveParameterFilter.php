<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\RequestStrategy;

use Slothsoft\Core\IO\Sanitizer\StringSanitizer;
use Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\AbstractMapParameterFilter;

/** Sanitizes the download example's named parameters before binding its DTO. */
final class DownloadArchiveParameterFilter extends AbstractMapParameterFilter {
    protected function createValueSanitizers(): array {
        return [
            'stage' => new StringSanitizer('asset'),
            'action' => new StringSanitizer()
        ];
    }
    
    public function bindArguments(array $sanitized): DownloadArchiveArguments {
        return new DownloadArchiveArguments($sanitized['stage'], $sanitized['action']);
    }
}
