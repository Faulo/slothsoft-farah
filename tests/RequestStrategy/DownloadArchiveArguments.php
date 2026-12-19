<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\RequestStrategy;

use Slothsoft\Farah\Module\Asset\AssetArgumentsInterface;

/** Typed parameters for the download example. */
final readonly class DownloadArchiveArguments implements AssetArgumentsInterface {
    public function __construct(public string $stage, public string $action) {
    }
}
