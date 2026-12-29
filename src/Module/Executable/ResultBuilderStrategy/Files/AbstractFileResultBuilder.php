<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\Files;

use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Core\IO\Writable\FileWriterInterface;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Executable\ExecutableInterface;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\ResultBuilderStrategyInterface;
use Slothsoft\Farah\Module\Result\ResultStrategies;
use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\DOMWriterStreamBuilder;
use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\FileInfoStreamBuilder;
use SplFileInfo;

/**
 * Result builder for abstract file results.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 * @internal
 */
abstract class AbstractFileResultBuilder implements ResultBuilderStrategyInterface, FileWriterInterface, DOMWriterInterface {
    
    public function __construct(protected readonly FarahUrl $url, protected readonly SplFileInfo $file) {
    }
    
    public function normalizeStreamIdentifier(ExecutableInterface $context, FarahUrlStreamIdentifier $requested): FarahUrlStreamIdentifier {
        return match ($requested) {
            FarahUrlStreamIdentifier::createXml() => FarahUrlStreamIdentifier::createXml(),
            default => FarahUrlStreamIdentifier::createEmpty()
        };
    }
    
    public function buildResultStrategies(ExecutableInterface $context, FarahUrlStreamIdentifier $type): ResultStrategies {
        $streamBuilder = match ($type) {
            FarahUrlStreamIdentifier::createXml() => new DOMWriterStreamBuilder($this, $this->file->getFilename()),
            default => new FileInfoStreamBuilder($this->file, $this->file->getFilename())
        };
        return new ResultStrategies($streamBuilder);
    }
    
    public function toFile(): SplFileInfo {
        return $this->file;
    }
}
