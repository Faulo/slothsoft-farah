<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy;

use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\Module\Asset\AssetArgumentsInterface;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Executable\ExecutableStrategies;

/**
 * Builds executable strategies from canonical and typed asset arguments.
 */
interface ExecutableBuilderStrategyInterface {
    
    /**
     * Build the executable strategy bundle using the asset and its sanitized arguments.
     * Read parameter values from $typedArgs; use $args for canonical URLs and cache paths.
     */
    public function buildExecutableStrategies(AssetInterface $context, FarahUrlArguments $args, AssetArgumentsInterface $typedArgs): ExecutableStrategies;
}

