<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable;

use Slothsoft\Farah\Exception\HttpDownloadAssetException;
use Slothsoft\Farah\Exception\HttpDownloadException;
use Slothsoft\Farah\Exception\HttpDownloadExecutableException;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Asset\LinkInstructionCollection;
use Slothsoft\Farah\Module\Asset\UseInstructionCollection;
use Slothsoft\Farah\Module\Module;
use Slothsoft\Farah\Module\Result\ReferencedResult;
use Slothsoft\Farah\Module\Result\Result;
use Slothsoft\Farah\Module\Result\ResultContainer;
use Slothsoft\Farah\Module\Result\ResultInterface;

/**
 * Runtime executable for an asset and a normalized argument set.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 * @internal
 */
final class Executable implements ExecutableInterface {
    
    const RESULT_IS_DEFAULT = '';
    
    public static function resultIsDefault(): FarahUrlStreamIdentifier {
        return FarahUrlStreamIdentifier::createFromString(self::RESULT_IS_DEFAULT);
    }
    
    const RESULT_IS_XML = 'xml';
    
    public static function resultIsXml(): FarahUrlStreamIdentifier {
        return FarahUrlStreamIdentifier::createFromString(self::RESULT_IS_XML);
    }
    
    const RESULT_IS_HTML = 'html';
    
    public static function resultIsHtml(): FarahUrlStreamIdentifier {
        return FarahUrlStreamIdentifier::createFromString(self::RESULT_IS_HTML);
    }
    
    private AssetInterface $ownerAsset;
    
    private FarahUrlArguments $args;
    
    private ExecutableStrategies $strategies;
    
    private ResultContainer $results;
    
    public function __construct(AssetInterface $ownerAsset, FarahUrlArguments $args, ExecutableStrategies $strategies) {
        $this->ownerAsset = $ownerAsset;
        $this->args = $args;
        $this->strategies = $strategies;
        $this->results = new ResultContainer();
    }
    
    public function getUrlArguments(): FarahUrlArguments {
        return $this->args;
    }
    
    private ?ExecutableInterface $referencedExecutable = null;
    
    private function lookupReferencedExecutable(): ?ExecutableInterface {
        if ($this->referencedExecutable === null) {
            $reference = $this->ownerAsset->resolveReference($this->args);
            if ($reference !== null) {
                $this->referencedExecutable = Module::resolveToExecutable($reference);
            }
        }
        return $this->referencedExecutable;
    }
    
    private ?UseInstructionCollection $useInstructions = null;
    
    public function lookupUseInstructions(): UseInstructionCollection {
        return $this->useInstructions ??= $this->lookupReferencedExecutable()?->lookupUseInstructions()
            ?? $this->strategies->instructionBuilder->buildUseInstructions($this->ownerAsset, $this->args);
    }
    
    private ?LinkInstructionCollection $linkInstructions = null;
    
    public function lookupLinkInstructions(): LinkInstructionCollection {
        return $this->linkInstructions ??= $this->lookupReferencedExecutable()?->lookupLinkInstructions()
            ?? $this->strategies->instructionBuilder->buildLinkInstructions($this->ownerAsset, $this->args);
    }
    
    private function normalizeStreamIdentifier(FarahUrlStreamIdentifier $requested): FarahUrlStreamIdentifier {
        $reference = $this->resolveReference($requested);
        if ($reference === null) {
            return $this->strategies->resultBuilder->normalizeStreamIdentifier($this, $requested);
        }
        if ($requested === self::resultIsDefault()) {
            return $requested;
        }
        
        $default = $this->ownerAsset->resolveReference($this->args);
        if ($reference === $default) {
            return self::resultIsDefault();
        }
        if ($default?->withStreamIdentifier($requested) !== $reference) {
            // A stream-specific reference has its own local name.
            return $requested;
        }
        
        $target = $this->lookupReferencedExecutable();
        if (! $target instanceof self) {
            return $requested;
        }
        $canonical = $target->normalizeStreamIdentifier($requested);
        if ($canonical === $target->normalizeStreamIdentifier($default->getStreamIdentifier())) {
            return self::resultIsDefault();
        }
        
        // Dropping an explicit override would reinstate the reference's named default.
        return $canonical === self::resultIsDefault()
            ? $requested
            : $canonical;
    }
    
    private function resolveReference(FarahUrlStreamIdentifier $type): ?FarahUrl {
        return $this->ownerAsset->resolveReference($this->args, $type === self::resultIsDefault()
            ? null
            : $type);
    }
    
    public function lookupResult(FarahUrlStreamIdentifier|string $type): ResultInterface {
        if (is_string($type)) {
            $type = FarahUrlStreamIdentifier::createFromString($type);
        }
        
        $type = $this->normalizeStreamIdentifier($type);
        if (! $this->results->has($type)) {
            $this->results->put($type, $this->createResult($type));
        }
        return $this->results->get($type);
    }
    
    private function createResult(FarahUrlStreamIdentifier $type): ResultInterface {
        try {
            $reference = $this->resolveReference($type);
            if ($reference !== null) {
                return new ReferencedResult($this->createUrl($type), Module::resolveToResult($reference));
            }
            $strategies = $this->strategies->resultBuilder->buildResultStrategies($this, $type);
            return new Result($this, $type, $strategies);
        } catch (HttpDownloadAssetException $e) {
            $strategies = $e->getStrategies()->resultBuilder->buildResultStrategies($this, $type);
            $result = new Result($this, $type, $strategies);
            throw new HttpDownloadException($result, $e->isInline());
        } catch (HttpDownloadExecutableException $e) {
            $result = new Result($this, $type, $e->getExecutable());
            throw new HttpDownloadException($result, $e->isInline());
        }
    }
    
    public function lookupDefaultResult(): ResultInterface {
        return $this->lookupResult(self::resultIsDefault());
    }
    
    public function lookupXmlResult(): ResultInterface {
        return $this->lookupResult(self::resultIsXml());
    }
    
    public function createUrl(FarahUrlStreamIdentifier|string|null $fragment = null): FarahUrl {
        return $this->ownerAsset->createUrl($this->args, $fragment);
    }
    
    public function createRealUrl(FarahUrlStreamIdentifier|string|null $fragment = null): FarahUrl {
        if ($fragment === self::RESULT_IS_DEFAULT || $fragment === self::resultIsDefault()) {
            // The default result of a proxy uses the stream selected by its reference.
            $fragment = null;
        }
        return $this->ownerAsset->createRealUrl($this->args, $fragment);
    }
}
