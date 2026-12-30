<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Configuration;

use LogicException;
use OutOfBoundsException;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Asset\ParameterSupplierStrategy\ParameterSupplierStrategyInterface;
use Slothsoft\Farah\Module\Module;
use UnexpectedValueException;

enum EFormat: string {
    case Xml = 'xml';
}

final readonly class ConfigSupplier implements ParameterSupplierStrategyInterface {
    /** @param list<string> $labels */
    public function __construct(
        #[InjectConfig('example.module.enabled')] private bool $enabled,
        #[InjectConfig('example.module.labels')] private array $labels,
        #[InjectConfig('example.module.format')] private EFormat $format,
        private string $fallback = 'default'
    ) {
    }
    
    public function supplyParameters(AssetInterface $context): iterable {
        return [
            'label' => $this->enabled
                ? $this->labels[0]
                : $this->fallback,
            'format' => $this->format->value
        ];
    }
}

final class ConfigurationTest extends TestCase {
    private const ROOT = __DIR__ . '/../../test-files/config/';
    
    #[Test]
    #[RunInSeparateProcess]
    public function testSiteOverridesReachEarlierModuleStrategies(): void {
        Module::registerWithXmlManifestAndDefaultAssets('example@module', self::ROOT . 'base');
        Module::registerWithXmlManifestAndDefaultAssets('example@site', self::ROOT . 'site');
        $this->assertSame(['keep' => 3, 'change' => 5], Module::getConfig('example.module.nested'));
        $this->assertSame(['three'], Module::getConfig('example.module.labels'));
        $this->assertNull(Module::getConfig('example.module.optional'));
        $this->assertSame('linked', Module::getConfig('slothsoft.farah.translation.mode'));
        $asset = Module::resolveToAsset(FarahUrl::createFromReference('farah://example@module/configured'));
        $this->assertSame(['label' => 'three', 'format' => 'xml'], iterator_to_array($asset->getSuppliedParameters()));
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testEmptyListClearsAndEmptyMappingPreserves(): void {
        Module::registerWithXmlManifestAndDefaultAssets('example@module', self::ROOT . 'base');
        Module::registerWithXmlManifestAndDefaultAssets('example@clear', self::ROOT . 'clear');
        $this->assertSame([], Module::getConfig('example.module.labels'));
        $this->assertSame(3, Module::getConfig('example.module.nested.keep'));
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage('example.module.format');
        ConfigurationInjector::create(ConfigSupplier::class);
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testSnapshotPreservesEmptyContainersAndIsolatesNestedMaps(): void {
        $config = new Configuration();
        $config->load(self::ROOT . 'site');
        $settings = $config->snapshot();
        $sample = $settings->example->module->sample;
        $this->assertIsObject($sample->emptyMap);
        $this->assertSame([], $sample->emptyList);
        $sample->nestedList[0]->ratio = 99;
        $this->assertSame(0.125, $config->snapshot()->example->module->sample->nestedList[0]->ratio);
        $this->expectException(LogicException::class);
        $config->load(self::ROOT . 'base');
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testMissingSettingReportsPath(): void {
        $this->expectException(OutOfBoundsException::class);
        $this->expectExceptionMessage('example.module.enabled');
        ConfigurationInjector::create(ConfigSupplier::class);
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testOnlyConfiguredModulesMustRegisterBeforeFirstRead(): void {
        $this->assertFalse(Module::getConfig('slothsoft.farah.tracking.enabled'));
        Module::registerWithXmlManifestAndDefaultAssets('example@plain', self::ROOT . '../test-module');
        $this->expectException(LogicException::class);
        Module::registerWithXmlManifestAndDefaultAssets('example@late', self::ROOT . 'site');
    }
}
