<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module;

use OutOfBoundsException;
use Slothsoft\Core\FileSystem;
use Slothsoft\Core\IO\FileInfoFactory;
use Slothsoft\Core\IO\Writable\ChunkWriterInterface;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Core\IO\Writable\FileWriterInterface;
use Slothsoft\Core\IO\Writable\StreamWriterInterface;
use Slothsoft\Core\ServerEnvironment;
use Slothsoft\Farah\Configuration\Configuration;
use Slothsoft\Farah\Exception\ModuleNotFoundException;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlAuthority;
use Slothsoft\Farah\Kernel;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Executable\ExecutableInterface;
use Slothsoft\Farah\Module\Manifest\AssetBuilderStrategy\DefaultAssetBuilder;
use Slothsoft\Farah\Module\Manifest\Manifest;
use Slothsoft\Farah\Module\Manifest\ManifestContainer;
use Slothsoft\Farah\Module\Manifest\ManifestInterface;
use Slothsoft\Farah\Module\Manifest\ManifestStrategies;
use Slothsoft\Farah\Module\Manifest\TreeLoaderStrategy\XmlTreeLoader;
use Slothsoft\Farah\Module\Result\ResultInterface;
use SplFileInfo;

/**
 * Registry and resolver for Farah modules, manifests, assets, executables, and results.
 *
 * @author Daniel Schulz
 * @since 2018-01-23
 */
final class Module {
    
    private static function getInstance(): self {
        static $instance;
        if ($instance === null) {
            $instance = new Module();
        }
        return $instance;
    }
    
    private FarahUrlAuthority $defaultModule;
    
    public static function getBaseUrl(): FarahUrl {
        $authority = Kernel::hasCurrentSitemap()
            ? Kernel::getCurrentSitemap()->getAssetAuthority()
            : self::getDefaultModule();
        return FarahUrl::createFromComponents($authority);
    }
    
    /**
     * Returns the fallback authority used when there is no active sitemap.
     */
    public static function getDefaultModule(): FarahUrlAuthority {
        return self::getInstance()->defaultModule;
    }
    
    /**
     * Selects a registered module as the fallback authority.
     *
     * @throws ModuleNotFoundException
     */
    public static function setDefaultModule(FarahUrlAuthority|string $authority): void {
        if (is_string($authority)) {
            $authority = FarahUrlAuthority::createFromHttpAuthority($authority);
        }
        $module = self::getInstance();
        $module->getManifest($authority);
        $module->defaultModule = $authority;
    }
    
    /**
     * Register a module with explicit strategies and optionally select it as the fallback authority.
     */
    public static function register(FarahUrlAuthority|string $authority, string $assetDirectory, ManifestStrategies $strategies, bool $makeDefault = true): void {
        if (is_string($authority)) {
            $authority = FarahUrlAuthority::createFromHttpAuthority($authority);
        }
        $module = self::getInstance();
        $manifest = $module->createManifest($authority, $assetDirectory, $strategies);
        $module->configuration->load($assetDirectory);
        $module->setManifest($authority, $manifest);
        if ($makeDefault) {
            $module->defaultModule = $authority;
        }
    }
    
    /**
     * Register a module from its XML manifest and optionally select it as the fallback authority.
     */
    public static function registerWithXmlManifestAndDefaultAssets(FarahUrlAuthority|string $authority, string $assetDirectory, bool $makeDefault = true): void {
        if (is_string($authority)) {
            $authority = FarahUrlAuthority::createFromHttpAuthority($authority);
        }
        self::register($authority, $assetDirectory, new ManifestStrategies(new XmlTreeLoader(), new DefaultAssetBuilder($authority)), $makeDefault);
    }
    
    public static function resolveToManifest(FarahUrl $url): ManifestInterface {
        return self::getInstance()->getManifest($url->getAssetAuthority());
    }
    
    public static function resolveToAsset(FarahUrl $url): AssetInterface {
        return self::resolveToManifest($url)->lookupAsset($url->getAssetPath());
    }
    
    public static function resolveToExecutable(FarahUrl $url): ExecutableInterface {
        return self::resolveToAsset($url)->lookupExecutable($url->getQueryArguments());
    }
    
    public static function resolveToResult(FarahUrl $url): ResultInterface {
        return self::resolveToExecutable($url)->lookupResult($url->getStreamIdentifier());
    }
    
    public static function resolveToDOMWriter(FarahUrl $url): DOMWriterInterface {
        return self::resolveToResult($url)->lookupDOMWriter();
    }
    
    public static function resolveToFileWriter(FarahUrl $url): FileWriterInterface {
        return self::resolveToResult($url)->lookupFileWriter();
    }
    
    public static function resolveToStreamWriter(FarahUrl $url): StreamWriterInterface {
        return self::resolveToResult($url)->lookupStreamWriter();
    }
    
    public static function resolveToChunkWriter(FarahUrl $url): ChunkWriterInterface {
        return self::resolveToResult($url)->lookupChunkWriter();
    }
    
    public function createCachedFile(string $fileName, FarahUrl $context): SplFileInfo {
        $path = $this->buildPath(ServerEnvironment::getCacheDirectory(), $context);
        FileSystem::ensureDirectory($path);
        return FileInfoFactory::createFromPath($path . DIRECTORY_SEPARATOR . $fileName);
    }
    
    public function createDataFile(string $fileName, FarahUrl $context): SplFileInfo {
        $path = $this->buildPath(ServerEnvironment::getDataDirectory(), $context);
        FileSystem::ensureDirectory($path);
        return FileInfoFactory::createFromPath($path . DIRECTORY_SEPARATOR . $fileName);
    }
    
    private function buildPath(string $rootDirectory, FarahUrl $context): string {
        $rootDirectory .= DIRECTORY_SEPARATOR . $context->getAssetAuthority()->getVendor();
        $rootDirectory .= DIRECTORY_SEPARATOR . $context->getAssetAuthority()->getModule();
        
        $path = $context->getAssetPath()->getSegments();
        if ($path !== []) {
            $rootDirectory .= DIRECTORY_SEPARATOR . implode(DIRECTORY_SEPARATOR, $path);
        }
        
        $rootDirectory .= DIRECTORY_SEPARATOR . md5($context->getQuery());
        
        $fragment = $context->getFragment();
        if ($fragment !== '') {
            $rootDirectory .= "#$fragment";
        }
        
        return $rootDirectory;
    }
    
    /** Read a dotted path from the registered modules' merged config.yaml files. */
    public static function getConfig(string $path): mixed {
        return self::getInstance()->configuration->get($path);
    }
    
    private readonly Configuration $configuration;
    
    private readonly ManifestContainer $manifests;
    
    private function __construct() {
        $this->configuration = new Configuration();
        $this->manifests = new ManifestContainer();
    }
    
    private function createManifest(FarahUrlAuthority $authority, string $assetDirectory, ManifestStrategies $strategies): ManifestInterface {
        return new Manifest($this, $authority, $assetDirectory, $strategies);
    }
    
    private function setManifest(FarahUrlAuthority $authority, ManifestInterface $manifest): void {
        $this->manifests->put($authority, $manifest);
    }
    
    private function getManifest(FarahUrlAuthority $authority): ManifestInterface {
        try {
            return $this->manifests->get($authority);
        } catch (OutOfBoundsException) {
            throw new ModuleNotFoundException((string) $authority);
        }
    }
    
    public static function clearAllCachedAssets(): void {
        $module = self::getInstance();
        foreach ($module->manifests as $manifest) {
            $manifest->clearCachedAssets();
        }
    }
}
