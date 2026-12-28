<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy;

use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Executable\Executable;
use Slothsoft\Farah\Module\Executable\ExecutableInterface;
use Slothsoft\Farah\Module\Result\ResultStrategies;
use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\DOMWriterStreamBuilder;
use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\HTML5DOMWriterStreamBuilder;

/**
 * Result builder strategy for d o m writer executable results.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 */
final readonly class DOMWriterResultBuilder implements ResultBuilderStrategyInterface {
    
    private DOMWriterInterface $writer;
    
    private string $fileName;
    
    public function __construct(DOMWriterInterface $writer, string $fileName = 'index') {
        $this->writer = $writer;
        $this->fileName = $fileName;
    }
    
    public function normalizeStreamIdentifier(ExecutableInterface $context, FarahUrlStreamIdentifier $requested): FarahUrlStreamIdentifier {
        return $requested === Executable::resultIsHtml()
            ? $requested
            : FarahUrlStreamIdentifier::createEmpty();
    }
    
    public function buildResultStrategies(ExecutableInterface $context, FarahUrlStreamIdentifier $type): ResultStrategies {
        $streamBuilder = $type === Executable::resultIsHtml()
            ? new HTML5DOMWriterStreamBuilder($this->writer, $this->fileName)
            : new DOMWriterStreamBuilder($this->writer, $this->fileName);
        return new ResultStrategies($streamBuilder);
    }
}
