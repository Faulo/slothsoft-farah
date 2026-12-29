<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Module;
use WeakReference;

/**
 * AssetTest
 *
 * @see Asset
 *
 * @internal
 */
final class AssetTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(Asset::class), "Failed to load class 'Slothsoft\Farah\Module\Asset\Asset'!");
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testNumericQueryNamesSurviveParameterFiltering(): void {
        $url = FarahUrl::createFromReference('farah://slothsoft@farah/current-request?0=value&01=other');
        $executable = Module::resolveToExecutable($url);
        
        $this->assertSame('value', $executable->getUrlArguments()->get('0'));
        $this->assertSame('other', $executable->getUrlArguments()->get('01'));
        $this->assertSame('0=value&01=other', (string) $executable->getUrlArguments());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testNumericQueryNamesCanBeRemovedByParameterFiltering(): void {
        $url = FarahUrl::createFromReference('farah://slothsoft@farah/font-face-generator?0=value');
        $executable = Module::resolveToExecutable($url);
        
        $this->assertFalse($executable->getUrlArguments()->has('0'));
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testInterruptedTraversalDoesNotCachePartialChildren(): void {
        Module::registerWithXmlManifestAndDefaultAssets('test@children', dirname(__DIR__, 3) . '/test-files/test-module');
        $parent = Module::resolveToAsset(FarahUrl::createFromReference('farah://test@children/tests'));
        $paused = $parent->getAssetChildren();
        foreach ($paused as $child) {
            $this->assertSame('html', $child->getUrlPath()->getName());
            break;
        }
        $names = [];
        foreach ($parent->getAssetChildren() as $child) {
            $names[] = $child->getUrlPath()->getName();
        }
        $this->assertSame(['html', 'linking', 'linking-data'], $names);
        unset($paused);
        $this->assertCount(3, iterator_to_array($parent->getAssetChildren()));
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testCircularImportStopsAtTheActiveTraversal(): void {
        Module::registerWithXmlManifestAndDefaultAssets('test@circular', dirname(__DIR__, 3) . '/test-files/circular-import');
        $parent = Module::resolveToAsset(FarahUrl::createFromReference('farah://test@circular/circular'));
        $children = iterator_to_array($parent->getAssetChildren());
        $this->assertCount(1, $children);
        $this->assertSame('self', $children[0]->getUrlPath()->getName());
        $this->assertSame($children, iterator_to_array($parent->getAssetChildren()));
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testClearingAssetsReleasesSubManifest(): void {
        Module::registerWithXmlManifestAndDefaultAssets('test@children', dirname(__DIR__, 3) . '/test-files/test-module');
        $url = FarahUrl::createFromReference('farah://test@children/submodule');
        $asset = Module::resolveToAsset($url);
        $reference = WeakReference::create($asset);
        $this->assertSame('/submodule/test', (string) $asset->traverseTo('test')->getUrlPath());
        unset($asset);
        Module::clearAllCachedAssets();
        gc_collect_cycles();
        $this->assertNull($reference->get());
    }
}
