<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy;

use Slothsoft\Core\IO\Writable\Decorators\DOMWriterMemoryCache;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\DOMWriter\AssetFragmentDOMWriter;
use Slothsoft\Farah\Module\DOMWriter\LinkedDocumentCache;
use Slothsoft\Farah\Module\DOMWriter\TransformationDOMWriter;
use Slothsoft\Farah\Module\Executable\ExecutableInterface;
use Slothsoft\Farah\Module\Module;
use Slothsoft\Farah\Module\Result\ResultStrategies;
use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\DOMWriterStreamBuilder;
use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\HTML5DOMWriterStreamBuilder;
use Slothsoft\Farah\Translation\Translator;

/**
 * Result builder strategy for transformation executable results.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 * @internal
 */
final readonly class TransformationResultBuilder implements ResultBuilderStrategyInterface {
    
    private static function resultIsXslSource(): FarahUrlStreamIdentifier {
        return FarahUrlStreamIdentifier::createFromString('xsl-source');
    }
    
    public function normalizeStreamIdentifier(ExecutableInterface $context, FarahUrlStreamIdentifier $requested): FarahUrlStreamIdentifier {
        if ($requested === FarahUrlStreamIdentifier::createHtml()) {
            return $requested;
        }
        if ($requested === self::resultIsXslSource() && $context->lookupUseInstructions()->templateUrl !== null) {
            return $requested;
        }
        return FarahUrlStreamIdentifier::createEmpty();
    }
    
    public function __construct(private Translator $translator) {
    }
    
    public function buildResultStrategies(ExecutableInterface $context, FarahUrlStreamIdentifier $type): ResultStrategies {
        $isHtml = $type === FarahUrlStreamIdentifier::createHtml();
        $useInstructions = $context->lookupUseInstructions();
        $linkInstructions = $context->lookupLinkInstructions();
        
        $templateUrl = $type === self::resultIsXslSource()
            ? null
            : $useInstructions->templateUrl;
        $writer = new AssetFragmentDOMWriter($useInstructions->rootUrl, $useInstructions->dataWriters);
        
        if ($templateUrl !== null) {
            $template = Module::resolveToDOMWriter($templateUrl->withStreamIdentifier(FarahUrlStreamIdentifier::createXml()));
            $writer = new TransformationDOMWriter($writer, $template, $useInstructions->rootUrl);
            $writer = $this->translator->translate($writer, $useInstructions->rootUrl, $linkInstructions);
        }
        
        $writer = $linkInstructions->hasDocumentLinks()
            ? new LinkedDocumentCache($writer, $linkInstructions)
            : new DOMWriterMemoryCache($writer);
        
        $streamBuilder = $isHtml
            ? new HTML5DOMWriterStreamBuilder($writer, 'transformation')
            : new DOMWriterStreamBuilder($writer, 'transformation');
        return new ResultStrategies($streamBuilder);
    }
}
