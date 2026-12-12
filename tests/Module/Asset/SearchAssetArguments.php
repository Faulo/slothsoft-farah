<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset;

final readonly class SearchAssetArguments implements AssetArgumentsInterface {
    
    /** @param array{search?: array{name?: string, price_gt?: float|null, modes?: list<ESearchMode>}} $query */
    public function __construct(public ESearchMode $mode, public float $weight, public ?string $label, public array $query) {
    }
}
