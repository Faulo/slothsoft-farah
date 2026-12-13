<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset;

use Ds\Vector;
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
use Slothsoft\Farah\Module\Manifest\Manifest;
use Slothsoft\Farah\Module\Manifest\ManifestInterface;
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
    
    private ManifestInterface $ownerManifest;
    
    private LeanElement $manifestElement;
    
    private FarahUrlPath $urlPath;
    
    private AssetStrategies $strategies;
    
    private ExecutableContainer $executables;
    
    /** @var Vector<AssetInterface>|null */
    private ?Vector $assetChildren;
    
    public function __construct(ManifestInterface $ownerManifest, LeanElement $manifestElement, FarahUrlPath $urlPath, AssetStrategies $strategies) {
        $this->ownerManifest = $ownerManifest;
        $this->manifestElement = $manifestElement;
        $this->urlPath = $urlPath;
        $this->strategies = $strategies;
        $this->executables = new ExecutableContainer();
        $this->assetChildren = null;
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
        if ($this->assetChildren === null) {
            /** @var Vector<AssetInterface> $children */
            $children = new Vector();
            $this->assetChildren = $children;
            /** @var string $childPath */
            foreach ($this->strategies->pathResolver->loadChildren($this) as $childPath) {
                $childAsset = $this->traverseTo($childPath);
                if ($childAsset->isImportSelfInstruction()) {
                    $referencedAsset = Module::resolveToAsset($childAsset->createRealUrl());
                    yield $referencedAsset;
                    $this->assetChildren[] = $referencedAsset;
                }
                if ($childAsset->isImportChildrenInstruction()) {
                    $referencedAsset = Module::resolveToAsset($childAsset->createRealUrl());
                    foreach ($referencedAsset->getAssetChildren() as $importedAsset) {
                        yield $importedAsset;
                        $this->assetChildren[] = $importedAsset;
                    }
                }
                yield $childAsset;
                $this->assetChildren[] = $childAsset;
            }
        } else {
            yield from $this->assetChildren;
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
    
    private const URL_PREFERS_GLOBAL_PARAMS = false;
    
    public function createRealUrl(FarahUrlArguments|string|null $args = null, FarahUrlStreamIdentifier|string|null $fragment = null): FarahUrl {
        if (! $this->manifestElement->hasAttribute(Manifest::ATTR_REFERENCE)) {
            return $this->createUrl($args, $fragment);
        }
        
        $ref = $this->manifestElement->getAttribute(Manifest::ATTR_REFERENCE);
        $url = FarahUrl::createFromReference($ref);
        
        if ($args !== null) {
            $url = $url->withAdditionalQueryArguments($args instanceof FarahUrlArguments ? $args : FarahUrlArguments::createFromQuery((string) $args), self::URL_PREFERS_GLOBAL_PARAMS);
        }
        
        if ($fragment !== null) {
            $url = $url->withStreamIdentifier($fragment instanceof FarahUrlStreamIdentifier ? $fragment : FarahUrlStreamIdentifier::createFromString((string) $fragment));
        }
        
        return Module::resolveToResult($url)->createRealUrl();
    }
    
    public function getUrlPath(): FarahUrlPath {
        return $this->urlPath;
    }
    
    public function getFileInfo(): SplFileInfo {
        return new SplFileInfo($this->manifestElement->getAttribute(Manifest::ATTR_REALPATH));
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
