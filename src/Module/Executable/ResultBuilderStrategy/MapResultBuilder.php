<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy;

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
final readonly class MapResultBuilder implements ResultBuilderStrategyInterface {
    
    /** @param array<array-key, StreamBuilderStrategyInterface> $streams Named streams indexed by fragment. */
    public function __construct(private StreamBuilderStrategyInterface $defaultStream, private array $streams = []) {
    }
    
    public function normalizeStreamIdentifier(ExecutableInterface $context, FarahUrlStreamIdentifier $requested): FarahUrlStreamIdentifier {
        return isset($this->streams[(string) $requested])
            ? $requested
            : FarahUrlStreamIdentifier::createEmpty();
    }
    
    public function buildResultStrategies(ExecutableInterface $context, FarahUrlStreamIdentifier $type): ResultStrategies {
        return new ResultStrategies($this->streams[(string) $type] ?? $this->defaultStream);
    }
}
