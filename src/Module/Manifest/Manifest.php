<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Manifest;

use Slothsoft\Core\XML\LeanElement;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\FarahUrl\FarahUrlAuthority;
use Slothsoft\Farah\FarahUrl\FarahUrlPath;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Asset\Asset;
use Slothsoft\Farah\Module\Asset\AssetContainer;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Module;
use SplFileInfo;

/**
 * Runtime manifest that loads, normalizes, and resolves Farah assets.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 * @internal
 */
final class Manifest implements ManifestInterface {
    
    /** Bump when normalized elements from an older cache cannot be used. */
    public const CACHE_VERSION = '2';
    
    // runtime-only asset tags
    public const TAG_DOCUMENT = 'document';
    
    public const TAG_ERROR = 'error';
    
    public const TAG_REQUEST_INFO = 'request-info';
    
    private readonly Module $ownerKernel;
    
    private readonly FarahUrlAuthority $authority;
    
    private readonly string $manifestDirectory;
    
    private readonly ManifestStrategies $strategies;
    
    private readonly AssetContainer $assets;
    
    private ?LeanElement $rootElement = null;
    
    public function __construct(Module $ownerKernel, FarahUrlAuthority $authority, string $manifestDirectory, ManifestStrategies $strategies) {
        $this->ownerKernel = $ownerKernel;
        $this->authority = $authority;
        $this->manifestDirectory = realpath($manifestDirectory)
            ?: $manifestDirectory;
        $this->strategies = $strategies;
        
        $this->assets = new AssetContainer();
    }
    
    public function getId(): string {
        return (string) $this->authority;
    }
    
    public function createUrl(FarahUrlPath|string|null $path = null, FarahUrlArguments|string|null $args = null, FarahUrlStreamIdentifier|string|null $fragment = null): FarahUrl {
        return FarahUrl::createFromComponents($this->authority, $path, $args, $fragment);
    }
    
    public function lookupAsset(FarahUrlPath|string $path): AssetInterface {
        if (is_string($path)) {
            $path = FarahUrlPath::createFromString($path);
        }
        return $this->lookupAssetTyped($path);
    }
    
    private function lookupAssetTyped(FarahUrlPath $path): AssetInterface {
        if ($this->assets->has($path)) {
            return $this->assets->get($path);
        }
        
        if ($path->isEmpty()) {
            $asset = $this->createAsset($this->getRootElement());
        } else {
            $parent = $this->lookupAssetTyped($path->withoutLastSegment());
            $element = $parent->getChildManifestElement($path->getName());
            $asset = $this->createAsset($element);
        }
        
        $this->assets->put($path, $asset);
        return $asset;
    }
    
    public function clearCachedAssets(): void {
        $this->assets->clear();
    }
    
    private function createAsset(LeanElement $element): AssetInterface {
        $strategies = $this->strategies->assetBuilder->buildAssetStrategies($this, $element);
        return new Asset($this, $element, FarahUrlPath::createFromString($element->getAttribute(ManifestVocabulary::ATTR_ASSETPATH)), $strategies);
    }
    
    public function createManifestFile(string $fileName): SplFileInfo {
        return new SplFileInfo($this->manifestDirectory . DIRECTORY_SEPARATOR . $fileName);
    }
    
    public function createCacheFile(string $fileName, FarahUrlPath|string|null $path = null, FarahUrlArguments|string|null $args = null, string|FarahUrlStreamIdentifier|null $fragment = null): SplFileInfo {
        return $this->ownerKernel->createCachedFile($fileName, $this->createUrl($path, $args, $fragment));
    }
    
    public function createDataFile(string $fileName, FarahUrlPath|string|null $path = null, FarahUrlArguments|string|null $args = null, string|FarahUrlStreamIdentifier|null $fragment = null): SplFileInfo {
        return $this->ownerKernel->createDataFile($fileName, $this->createUrl($path, $args, $fragment));
    }
    
    private function getRootElement(): LeanElement {
        if ($this->rootElement === null) {
            $this->rootElement = $this->strategies->treeLoader->loadTree($this);
        }
        return $this->rootElement;
    }
    
    public function normalizeManifestElement(LeanElement $parent, LeanElement $child): void {
        $this->strategies->assetBuilder->normalizeElement($child, $parent);
    }
    
    public function normalizeManifestTree(LeanElement $root): void {
        foreach ($this->getManifestAttributes() as $key => $val) {
            $root->setAttribute($key, $val);
        }
        $this->strategies->assetBuilder->normalizeElement($root);
    }
    
    /**
     * @return array<string, string>
     */
    private function getManifestAttributes(): array {
        return [
            ManifestVocabulary::ATTR_ID => $this->getId(),
            ManifestVocabulary::ATTR_NAME => $this->authority->getModule(),
            ManifestVocabulary::ATTR_ASSETPATH => '',
            ManifestVocabulary::ATTR_PATH => '',
            ManifestVocabulary::ATTR_REALPATH => $this->manifestDirectory
        ];
    }
}
