<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy;

use Slothsoft\Core\IO\Writable\Decorators\DOMWriterMemoryCache;
use Slothsoft\Farah\Dictionary;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\LinkDecorator\DecoratedDOMWriter;
use Slothsoft\Farah\Module\DOMWriter\AssetFragmentDOMWriter;
use Slothsoft\Farah\Module\DOMWriter\TransformationDOMWriter;
use Slothsoft\Farah\Module\DOMWriter\TranslationDOMWriter;
use Slothsoft\Farah\Module\DOMWriter\TranslationDOMWriter2;
use Slothsoft\Farah\Module\Executable\Executable;
use Slothsoft\Farah\Module\Executable\ExecutableInterface;
use Slothsoft\Farah\Module\Module;
use Slothsoft\Farah\Module\Result\ResultStrategies;
use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\DOMWriterStreamBuilder;
use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\HTML5DOMWriterStreamBuilder;

/**
 * Result builder strategy for transformation executable results.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 */
final class TransformationResultBuilder implements ResultBuilderStrategyInterface {
    
    private static function resultIsXslSource(): FarahUrlStreamIdentifier {
        return FarahUrlStreamIdentifier::createFromString('xsl-source');
    }
    
    private static function resultIsXslTemplate(): FarahUrlStreamIdentifier {
        return FarahUrlStreamIdentifier::createFromString('xsl-template');
    }
    
    public function normalizeStreamIdentifier(ExecutableInterface $context, FarahUrlStreamIdentifier $requested): FarahUrlStreamIdentifier {
        if ($requested === Executable::resultIsHtml()) {
            return $requested;
        }
        if (($requested === self::resultIsXslSource() || $requested === self::resultIsXslTemplate()) && $context->lookupUseInstructions()->templateUrl !== null) {
            return $requested;
        }
        return Executable::resultIsDefault();
    }
    
    private bool $translateResult;
    
    private bool $decorateResult;
    
    private bool $cacheResult;
    
    public function __construct(bool $translateResult = true, bool $decorateResult = true, bool $cacheResult = true) {
        $this->translateResult = $translateResult;
        $this->decorateResult = $decorateResult;
        $this->cacheResult = $cacheResult;
    }
    
    public static bool $translateDictionaryAlpha = true;
    
    public static bool $translateDictionary = true;
    
    public function buildResultStrategies(ExecutableInterface $context, FarahUrlStreamIdentifier $type): ResultStrategies {
        $isHtml = $type === Executable::resultIsHtml();
        $useInstructions = $context->lookupUseInstructions();
        
        if ($useInstructions->templateUrl !== null && $type === self::resultIsXslTemplate()) {
            $template = Module::resolveToResult($useInstructions->templateUrl->withStreamIdentifier(Executable::resultIsXml()));
            return ResultStrategies::fromProxy($template);
        }
        
        $templateUrl = $type === self::resultIsXslSource()
            ? null
            : $useInstructions->templateUrl;
        $writer = new AssetFragmentDOMWriter($useInstructions->rootUrl);
        
        foreach ($useInstructions->dataWriters as $data) {
            $writer->appendChild($data);
        }
        
        if ($templateUrl !== null) {
            $template = Module::resolveToDOMWriter($templateUrl->withStreamIdentifier(Executable::resultIsXml()));
            $writer = new TransformationDOMWriter($writer, $template, $useInstructions->rootUrl);
            if ($this->translateResult) {
                if (self::$translateDictionaryAlpha) {
                    // translate data-dict attributes
                    $writer = new TranslationDOMWriter($writer, Dictionary::getInstance(), $useInstructions->rootUrl);
                }
                
                if (self::$translateDictionary) {
                    // translate sfd:dict attributes
                    $linkInstructions = $context->lookupLinkInstructions();
                    $writer = new TranslationDOMWriter2($writer, Dictionary::getInstance(), $linkInstructions->dictionaryUrls);
                }
            }
        }
        
        if ($this->decorateResult) {
            $linkInstructions = $context->lookupLinkInstructions();
            // add all <link> and <script> elements
            $writer = new DecoratedDOMWriter($writer, $linkInstructions->stylesheetUrls, $linkInstructions->scriptUrls, $linkInstructions->moduleUrls, $linkInstructions->contentUrls);
        }
        if ($this->cacheResult) {
            $writer = new DOMWriterMemoryCache($writer);
        }
        
        $streamBuilder = $isHtml
            ? new HTML5DOMWriterStreamBuilder($writer, 'transformation')
            : new DOMWriterStreamBuilder($writer, 'transformation');
        return new ResultStrategies($streamBuilder);
    }
}
