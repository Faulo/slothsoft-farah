<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Result;

use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\StreamBuilderStrategyInterface;

/**
 * Strategy bundle used when exposing a result through writer interfaces.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 */
final readonly class ResultStrategies {
    
    public function __construct(public StreamBuilderStrategyInterface $streamBuilder) {
    }
}

