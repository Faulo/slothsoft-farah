<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy;

use Slothsoft\Farah\Configuration\InjectConfig;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\Kernel;
use Slothsoft\Farah\Module\Asset\AssetArgumentsInterface;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Executable\ExecutableStrategies;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\FromManifestInstructionBuilder;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\TransformationResultBuilder;
use Slothsoft\Farah\Translation\ETranslationMode;
use Slothsoft\Farah\Translation\Translator;

/**
 * Executable builder strategy for assets whose executable results are defined in a manifest.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 * @internal
 */
final readonly class FromManifestExecutableBuilder implements ExecutableBuilderStrategyInterface {
    
    public function __construct(#[InjectConfig('slothsoft.farah.translation.mode')] private ETranslationMode $mode) {
    }
    
    public function buildExecutableStrategies(AssetInterface $context, FarahUrlArguments $args, AssetArgumentsInterface $typedArgs): ExecutableStrategies {
        $translator = new Translator($this->mode, Kernel::getRequestDictionary()->getLang());
        $resultBuilder = new TransformationResultBuilder($translator);
        $instructionBuilder = new FromManifestInstructionBuilder();
        return new ExecutableStrategies($resultBuilder, $instructionBuilder);
    }
}

