<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy;

use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Asset\LinkInstructionCollection;
use Slothsoft\Farah\Module\Asset\UseInstructionCollection;

/**
 * Builds use and link instructions for an asset with canonical arguments.
 */
interface InstructionBuilderStrategyInterface {
    
    /**
     * Collect manifest data, document data, and the template used to construct the result.
     */
    public function buildUseInstructions(AssetInterface $context, FarahUrlArguments $args): UseInstructionCollection;
    
    /**
     * Collect linked assets and register any linked dictionaries.
     */
    public function buildLinkInstructions(AssetInterface $context, FarahUrlArguments $args): LinkInstructionCollection;
}

