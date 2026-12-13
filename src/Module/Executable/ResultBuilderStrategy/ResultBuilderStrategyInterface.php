<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy;

use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Executable\ExecutableInterface;
use Slothsoft\Farah\Module\Result\ResultStrategies;

/**
 * Selects result strategies for an executable and a requested stream.
 */
interface ResultBuilderStrategyInterface {
    
    /**
     * Report whether this stream requires a result distinct from the default stream.
     */
    public function isDifferentFromDefault(FarahUrlStreamIdentifier $type): bool;
    
    /**
     * Build the strategy bundle for the executable and stream identifier.
     */
    public function buildResultStrategies(ExecutableInterface $context, FarahUrlStreamIdentifier $type): ResultStrategies;
}

