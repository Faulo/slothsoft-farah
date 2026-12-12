<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy;

use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\Module\Asset\AssetArgumentsInterface;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Executable\ExecutableStrategies;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\ProxyInstructionBuilder;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\ProxyResultBuilder;
use Slothsoft\Farah\Module\Module;

/**
 * Executable builder strategy for assets that proxy another Farah reference.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 */
final class FromReferenceExecutableBuilder implements ExecutableBuilderStrategyInterface {
    
    public function buildExecutableStrategies(AssetInterface $context, FarahUrlArguments $args, AssetArgumentsInterface $typedArgs): ExecutableStrategies {
        $url = $context->createRealUrl($args);
        $executable = Module::resolveToExecutable($url);
        $resultBuilder = new ProxyResultBuilder($executable, $url->getStreamIdentifier());
        $instructionBuilder = new ProxyInstructionBuilder($executable);
        return new ExecutableStrategies($resultBuilder, $instructionBuilder);
    }
}

