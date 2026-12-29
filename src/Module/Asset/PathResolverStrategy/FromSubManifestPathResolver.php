<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\PathResolverStrategy;

use Slothsoft\Core\DOMHelper;
use Slothsoft\Core\IO\FileInfo;
use Slothsoft\Core\XML\LeanElement;
use Slothsoft\Farah\Exception\AssetPathNotFoundException;
use Slothsoft\Farah\Exception\FileNotFoundException;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Manifest\Manifest;
use Slothsoft\Farah\Module\Manifest\ManifestVocabulary;
use Throwable;
use WeakMap;

/**
 * Path resolver strategy that loads child paths from a referenced sub-manifest.
 *
 * @author Daniel Schulz
 * @since 2025-09-22
 * @internal
 */
final readonly class FromSubManifestPathResolver implements PathResolverStrategyInterface {
    /** @var WeakMap<AssetInterface, array<array-key, LeanElement>> */
    private WeakMap $assets;
    
    public function __construct() {
        $this->assets = new WeakMap();
    }
    
    /**
     * @return array<array-key, LeanElement>
     */
    private function loadSubManifest(AssetInterface $context): array {
        $assets = $this->assets;
        return $assets[$context] ??= $this->readSubManifest($context);
    }
    
    /** @return array<array-key, LeanElement> */
    private function readSubManifest(AssetInterface $context): array {
        $manifest = $context->getManifest();
        $element = $context->getManifestElement();
        $directory = $element->getAttribute(ManifestVocabulary::ATTR_PATH);
        
        $xmlFile = $manifest->createManifestFile($directory . DIRECTORY_SEPARATOR . 'manifest.xml');
        
        if (! $xmlFile->isFile()) {
            throw new FileNotFoundException($xmlFile);
        }
        $xmlMTime = $xmlFile->getMTime();
        
        $tmpFile = $manifest->createCacheFile('manifest.tmp', $directory, FarahUrlArguments::createFromValueList([
            'loader' => hash_file('sha256', __FILE__),
            'format' => Manifest::CACHE_VERSION,
            'path' => $xmlFile->getRealPath()
        ]));
        
        if ($tmpFile->isFile()) {
            if ($tmpFile->getMTime() === $xmlMTime) {
                try {
                    $contents = FileInfo::readContents($tmpFile);
                    $subManifest = @unserialize($contents, [
                        'allowed_classes' => [
                            LeanElement::class
                        ]
                    ]);
                    if ($subManifest instanceof LeanElement && $subManifest->getTag()) {
                        $children = [];
                        foreach ($subManifest->getChildren() as $child) {
                            $name = $child->getAttribute(ManifestVocabulary::ATTR_NAME);
                            $children[$name] = $child;
                        }
                        return $children;
                    }
                } catch (Throwable) {
                }
            }
        }
        
        $dom = new DOMHelper();
        $subManifest = LeanElement::createTreeFromDOMDocument($dom->loadDocument($xmlFile->getRealPath()));
        
        foreach ([
                     ManifestVocabulary::ATTR_ID,
                     ManifestVocabulary::ATTR_NAME,
                     ManifestVocabulary::ATTR_ASSETPATH,
                     ManifestVocabulary::ATTR_PATH,
                     ManifestVocabulary::ATTR_REALPATH
                 ] as $attr) {
            $subManifest->setAttribute($attr, $element->getAttribute($attr));
        }
        
        $children = [];
        foreach ($subManifest->getChildren() as $child) {
            $manifest->normalizeManifestElement($child, $subManifest);
            $name = $child->getAttribute(ManifestVocabulary::ATTR_NAME);
            $children[$name] = $child;
        }
        
        file_put_contents((string) $tmpFile, serialize($subManifest));
        touch((string) $tmpFile, $xmlMTime);
        
        return $children;
    }
    
    /**
     * @return iterable<string>
     */
    public function loadChildren(AssetInterface $context): iterable {
        $children = $this->loadSubManifest($context);
        
        return array_map('strval', array_keys($children));
    }
    
    public function resolvePath(AssetInterface $context, string $name): LeanElement {
        $children = $this->loadSubManifest($context);
        
        if (! isset($children[$name])) {
            throw new AssetPathNotFoundException($context, $name, array_keys($children));
        }
        
        return $children[$name];
    }
}
