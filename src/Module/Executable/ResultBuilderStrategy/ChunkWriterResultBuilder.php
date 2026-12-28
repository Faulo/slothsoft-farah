<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy;

use Slothsoft\Core\IO\Writable\ChunkWriterInterface;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Executable\ExecutableInterface;
use Slothsoft\Farah\Module\Result\ResultStrategies;
use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\ChunkWriterStreamBuilder;

/**
 * Result builder strategy for chunk writer executable results.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 */
final readonly class ChunkWriterResultBuilder implements ResultBuilderStrategyInterface {
    
    private ChunkWriterInterface $writer;
    
    private string $fileName;
    
    private bool $isBufferable;
    
    public function __construct(ChunkWriterInterface $writer, string $fileName, bool $isBufferable = true) {
        $this->writer = $writer;
        $this->fileName = $fileName;
        $this->isBufferable = $isBufferable;
    }
    
    public function normalizeStreamIdentifier(ExecutableInterface $context, FarahUrlStreamIdentifier $requested): FarahUrlStreamIdentifier {
        return FarahUrlStreamIdentifier::createEmpty();
    }
    
    public function buildResultStrategies(ExecutableInterface $context, FarahUrlStreamIdentifier $type): ResultStrategies {
        $streamBuilder = new ChunkWriterStreamBuilder($this->writer, $this->fileName, $this->isBufferable);
        return new ResultStrategies($streamBuilder);
    }
}

