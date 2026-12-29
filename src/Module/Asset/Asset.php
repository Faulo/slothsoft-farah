<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset;

use Ds\Vector;
use Generator;
use Slothsoft\Core\XML\LeanElement;
use Slothsoft\Farah\Exception\HttpDownloadAssetException;
use Slothsoft\Farah\Exception\HttpDownloadException;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\FarahUrl\FarahUrlPath;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Executable\Executable;
use Slothsoft\Farah\Module\Executable\ExecutableContainer;
use Slothsoft\Farah\Module\Executable\ExecutableInterface;
use Slothsoft\Farah\Module\Manifest\ManifestInterface;
use Slothsoft\Farah\Module\Manifest\ManifestVocabulary;
use Slothsoft\Farah\Module\Module;
use SplFileInfo;

/**
 * Runtime representation of a manifest asset and its executable variants.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 * @internal
 */
final class Asset implements AssetInterface {
    
    private readonly ManifestInterface $ownerManifest;
    
    private readonly LeanElement $manifestElement;
    
    private readonly FarahUrlPath $urlPath;
    
    private readonly AssetStrategies $strategies;
    
    private readonly ExecutableContainer $executables;
    
    /** @var Vector<AssetInterface>|null */
    private ?Vector $assetChildren = null;
    
    /** @var Vector<AssetInterface>|null */
    private ?Vector $resolvingChildren = null;
    
    public function __construct(ManifestInterface $ownerManifest, LeanElement $manifestElement, FarahUrlPath $urlPath, AssetStrategies $strategies) {
        $this->ownerManifest = $ownerManifest;
        $this->manifestElement = $manifestElement;
        $this->urlPath = $urlPath;
        $this->strategies = $strategies;
        $this->executables = new ExecutableContainer();
    }
    
    public function __toString(): string {
        return (string) $this->createUrl();
    }
    
    public function getManifest(): ManifestInterface {
        return $this->ownerManifest;
    }
    
    public function getManifestElement(): LeanElement {
        return $this->manifestElement;
    }
    
    public function getChildManifestElement(string $name): LeanElement {
        return $this->strategies->pathResolver->resolvePath($this, $name);
    }
    
    /**
     * @return iterable<AssetInterface>
     */
    public function getAssetChildren(): iterable {
        if ($this->assetChildren !== null) {
            yield from $this->assetChildren;
            return;
        }
        // Recursive imports can see only the prefix resolved before this import.
        if ($this->resolvingChildren !== null) {
            yield from $this->resolvingChildren->toArray();
            return;
        }
        
        /** @var Vector<AssetInterface> $children */
        $children = new Vector();
        $source = $this->resolveChildren();
        while (true) {
            // Guard only the work of advancing the resolver. A paused consumer
            // must still be able to start an independent traversal.
            $this->resolvingChildren = $children;
            try {
                if (! $children->isEmpty()) {
                    $source->next();
                }
                if (! $source->valid()) {
                    break;
                }
            } finally {
                $this->resolvingChildren = null;
            }
            $child = $source->current();
            $children[] = $child;
            yield $child;
        }
        $this->assetChildren ??= $children;
    }
    
    /** @return Generator<int, AssetInterface> */
    private function resolveChildren(): Generator {
        foreach ($this->strategies->pathResolver->loadChildren($this) as $childPath) {
            $childAsset = $this->traverseTo($childPath);
            if ($childAsset->isImportSelfInstruction()) {
                yield Module::resolveToAsset($childAsset->createRealUrl());
            }
            if ($childAsset->isImportChildrenInstruction()) {
                $referencedAsset = Module::resolveToAsset($childAsset->createRealUrl());
                yield from $referencedAsset->getAssetChildren();
            }
            yield $childAsset;
        }
    }
    
    public function traverseTo(string $path): AssetInterface {
        $path = ltrim($path, "/");
        
        if ($path === '') {
            return $this;
        }
        
        $position = strpos($path, FarahUrlPath::SEPARATOR);
        
        if ($position === false) {
            $name = $path;
            $descendantPath = '';
        } else {
            $name = substr($path, 0, $position);
            $descendantPath = substr($path, $position + 1);
        }
        
        $asset = $this->ownerManifest->lookupAsset($this->urlPath->withLastSegment($name));
        
        if ($descendantPath === '') {
            return $asset;
        } else {
            return $asset->traverseTo($descendantPath);
        }
    }
    
    public function createCacheFile(string $fileName, FarahUrlArguments|string|null $args = null, FarahUrlStreamIdentifier|string|null $fragment = null): SplFileInfo {
        return $this->ownerManifest->createCacheFile($fileName, $this->getUrlPath(), $args, $fragment);
    }
    
    public function createDataFile(string $fileName, FarahUrlArguments|string|null $args = null, FarahUrlStreamIdentifier|string|null $fragment = null): SplFileInfo {
        return $this->ownerManifest->createDataFile($fileName, $this->getUrlPath(), $args, $fragment);
    }
    
    public function createUrl(FarahUrlArguments|string|null $args = null, FarahUrlStreamIdentifier|string|null $fragment = null): FarahUrl {
        return $this->ownerManifest->createUrl($this->getUrlPath(), $args, $fragment);
    }
    
    public function resolveReference(FarahUrlArguments|string|null $args = null, FarahUrlStreamIdentifier|string|null $fragment = null): ?FarahUrl {
        if (is_string($args)) {
            $args = FarahUrlArguments::createFromQuery($args);
        }
        if (is_string($fragment)) {
            $fragment = FarahUrlStreamIdentifier::createFromString($fragment);
        }
        return $this->strategies->referenceResolver->resolveReference($this, $args ?? FarahUrlArguments::createEmpty(), $fragment);
    }
    
    public function createRealUrl(FarahUrlArguments|string|null $args = null, FarahUrlStreamIdentifier|string|null $fragment = null): FarahUrl {
        $reference = $this->resolveReference($args, $fragment);
        return $reference === null
            ? $this->createUrl($args, $fragment)
            : Module::resolveToResult($reference)->createRealUrl();
    }
    
    public function getUrlPath(): FarahUrlPath {
        return $this->urlPath;
    }
    
    public function getFileInfo(): SplFileInfo {
        return new SplFileInfo($this->manifestElement->getAttribute(ManifestVocabulary::ATTR_REALPATH));
    }
    
    public function lookupExecutable(?FarahUrlArguments $args = null): ExecutableInterface {
        $supplied = $args === null
            ? $this->getManifestArguments()
            : $args->getValueList() + $this->getManifestArguments();
        $sanitized = $this->sanitizeArguments($supplied);
        $args = FarahUrlArguments::createFromValueList($sanitized);
        if (! $this->executables->has($args)) {
            $typedArgs = $this->strategies->parameterFilter->bindArguments($sanitized);
            $this->executables->put($args, $this->createExecutable($args, $typedArgs));
        }
        return $this->executables->get($args);
    }
    
    /** @return array<array-key, mixed> */
    private function getManifestArguments(): array {
        $data = iterator_to_array($this->getSuppliedParameters());
        foreach ($this->getAssetChildren() as $child) {
            if ($child->isParameterSupplierInstruction()) {
                foreach ($child->getSuppliedParameters() as $key => $val) {
                    $data[$key] = $val;
                }
            }
        }
        return $data;
    }
    
    /**
     * @return iterable<array-key, mixed>
     */
    public function getSuppliedParameters(): iterable {
        return $this->strategies->parameterSupplier->supplyParameters($this);
    }
    
    /**
     * @param array<array-key, mixed> $values
     * @return array<array-key, mixed>
     */
    private function sanitizeArguments(array $values): array {
        $filter = $this->strategies->parameterFilter;
        foreach (array_keys($values) as $name) {
            if (! $filter->isAllowedName((string) $name)) {
                unset($values[$name]);
            }
        }
        foreach ($filter->getValueSanitizers() as $name => $sanitizer) {
            $values[$name] = $sanitizer->apply($values[$name] ?? null);
        }
        return $values;
    }
    
    private function createExecutable(FarahUrlArguments $args, AssetArgumentsInterface $typedArgs): ExecutableInterface {
        try {
            $strategies = $this->strategies->executableBuilder->buildExecutableStrategies($this, $args, $typedArgs);
            return new Executable($this, $args, $strategies);
        } catch (HttpDownloadAssetException $e) {
            $strategies = $e->getStrategies();
            $executable = new Executable($this, $args, $strategies);
            throw new HttpDownloadException($executable->lookupResult(FarahUrlStreamIdentifier::createEmpty()), $e->isInline());
        }
    }
    
    public function isImportSelfInstruction(): bool {
        return $this->strategies->instruction->isImportSelf($this);
    }
    
    public function isImportChildrenInstruction(): bool {
        return $this->strategies->instruction->isImportChildren($this);
    }
    
    public function isUseManifestInstruction(): bool {
        return $this->strategies->instruction->isUseManifest($this);
    }
    
    public function isUseDocumentInstruction(): bool {
        return $this->strategies->instruction->isUseDocument($this);
    }
    
    public function isUseTemplateInstruction(): bool {
        return $this->strategies->instruction->isUseTemplate($this);
    }
    
    public function isLinkScriptInstruction(): bool {
        return $this->strategies->instruction->isLinkScript($this);
    }
    
    public function isLinkModuleInstruction(): bool {
        return $this->strategies->instruction->isLinkModule($this);
    }
    
    public function isLinkContentInstruction(): bool {
        return $this->strategies->instruction->isLinkContent($this);
    }
    
    public function isLinkDictionaryInstruction(): bool {
        return $this->strategies->instruction->isLinkDictionary($this);
    }
    
    public function isLinkStylesheetInstruction(): bool {
        return $this->strategies->instruction->isLinkStylesheet($this);
    }
    
    public function isParameterSupplierInstruction(): bool {
        return $this->strategies->instruction->isParameterSupplier($this);
    }
    
    public function normalizeManifestElement(LeanElement $child): void {
        $this->ownerManifest->normalizeManifestElement($this->manifestElement, $child);
    }
}
