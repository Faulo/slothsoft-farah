<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy;

use DOMDocument;
use Slothsoft\Core\IO\Writable\Delegates\DOMWriterFromDocumentDelegate;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Executable\ExecutableInterface;
use Slothsoft\Farah\Module\Result\ResultStrategies;
use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\DOMWriterStreamBuilder;
use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\NullStreamBuilder;

/**
 * Result builder strategy for null executable results.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 */
final readonly class NullResultBuilder implements ResultBuilderStrategyInterface {
    
    public function normalizeStreamIdentifier(ExecutableInterface $context, FarahUrlStreamIdentifier $requested): FarahUrlStreamIdentifier {
        return $requested === FarahUrlStreamIdentifier::createXml()
            ? $requested
            : FarahUrlStreamIdentifier::createEmpty();
    }
    
    public function buildResultStrategies(ExecutableInterface $context, FarahUrlStreamIdentifier $type): ResultStrategies {
        if ($type === FarahUrlStreamIdentifier::createXml()) {
            $url = $context->createRealUrl();
            $writer = new DOMWriterFromDocumentDelegate(static function () use ($url): DOMDocument {
                $document = new DOMDocument();
                $document->documentURI = (string) $url;
                $document->appendChild($document->createElement('null'));
                return $document;
            });
            return new ResultStrategies(new DOMWriterStreamBuilder($writer));
        } else {
            return new ResultStrategies(new NullStreamBuilder());
        }
    }
}

