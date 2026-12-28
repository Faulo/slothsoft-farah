<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy;

use Ds\Map;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Executable\ExecutableInterface;
use Slothsoft\Farah\Module\Result\ResultStrategies;
use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\StreamBuilderStrategyInterface;

/**
 * Result builder strategy for map executable results.
 *
 * @author Daniel Schulz
 * @since 2025-09-25
 */
final class MapResultBuilder implements ResultBuilderStrategyInterface {
    
    private StreamBuilderStrategyInterface $defaultStream;
    
    /** @var Map<FarahUrlStreamIdentifier, StreamBuilderStrategyInterface> */
    private Map $streams;
    
    public function __construct(StreamBuilderStrategyInterface $proxy) {
        $this->defaultStream = $proxy;
        $this->streams = new Map();
    }
    
    public function addStreamBuilder(FarahUrlStreamIdentifier $type, StreamBuilderStrategyInterface $proxy): void {
        $this->streams->put($type, $proxy);
    }
    
    public function normalizeStreamIdentifier(ExecutableInterface $context, FarahUrlStreamIdentifier $requested): FarahUrlStreamIdentifier {
        return $this->streams->hasKey($requested)
            ? $requested
            : FarahUrlStreamIdentifier::createEmpty();
    }
    
    public function buildResultStrategies(ExecutableInterface $context, FarahUrlStreamIdentifier $type): ResultStrategies {
        return new ResultStrategies($this->streams->get($type, $this->defaultStream));
    }
}
