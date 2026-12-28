<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset;

use Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy\ExecutableBuilderStrategyInterface;
use Slothsoft\Farah\Module\Asset\InstructionStrategy\InstructionStrategyInterface;
use Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\ParameterFilterStrategyInterface;
use Slothsoft\Farah\Module\Asset\ParameterSupplierStrategy\ParameterSupplierStrategyInterface;
use Slothsoft\Farah\Module\Asset\PathResolverStrategy\PathResolverStrategyInterface;
use Slothsoft\Farah\Module\Asset\ReferenceResolverStrategy\ReferenceResolverStrategyInterface;

/**
 * Strategy bundle used when resolving and executing a Farah asset.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 */
final readonly class AssetStrategies {
    
    public function __construct(
        public ExecutableBuilderStrategyInterface $executableBuilder,
        public PathResolverStrategyInterface $pathResolver,
        public ParameterFilterStrategyInterface $parameterFilter,
        public ParameterSupplierStrategyInterface $parameterSupplier,
        public InstructionStrategyInterface $instruction,
        public ReferenceResolverStrategyInterface $referenceResolver
    ) {
    }
}

