<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ReferenceResolverStrategy;

use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Asset\AssetInterface;

/**
 * Selects the immediate target of an asset representation.
 */
interface ReferenceResolverStrategyInterface {
    
    /**
     * Return null for local content. A null selector requests the configured default.
     * Leave further references and target stream normalization to the framework.
     */
    public function resolveReference(AssetInterface $context, FarahUrlArguments $args, ?FarahUrlStreamIdentifier $type): ?FarahUrl;
}
