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
     * Return the canonical cache key for this stream without rendering it.
     * Prefer the empty identifier for the default representation. Normalization must be idempotent.
     */
    public function normalizeStreamIdentifier(ExecutableInterface $context, FarahUrlStreamIdentifier $requested): FarahUrlStreamIdentifier;
    
    /**
     * Build the strategy bundle for the executable and stream identifier.
     */
    public function buildResultStrategies(ExecutableInterface $context, FarahUrlStreamIdentifier $type): ResultStrategies;
}

