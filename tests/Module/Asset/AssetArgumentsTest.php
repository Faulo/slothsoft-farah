<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\IO\Sanitizer\ArraySanitizer;
use Slothsoft\Core\IO\Sanitizer\IntegerSanitizer;
use Slothsoft\Core\IO\Sanitizer\SanitizerInterface;
use Slothsoft\Core\ServerEnvironment;
use Slothsoft\Core\XML\LeanElement;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\FarahUrl\FarahUrlPath;
use Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy\ExecutableBuilderStrategyInterface;
use Slothsoft\Farah\Module\Asset\InstructionStrategy\NullInstruction;
use Slothsoft\Farah\Module\Asset\ParameterFilterStrategy\ParameterFilterStrategyInterface;
use Slothsoft\Farah\Module\Asset\ParameterSupplierStrategy\NullParameterSupplier;
use Slothsoft\Farah\Module\Asset\PathResolverStrategy\NullPathResolver;
use Slothsoft\Farah\Module\Asset\ReferenceResolverStrategy\NullReferenceResolver;
use Slothsoft\Farah\Module\Executable\ExecutableInterface;
use Slothsoft\Farah\Module\Executable\ExecutableStrategies;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\NullResultBuilder;
use Slothsoft\Farah\Module\Manifest\ManifestInterface;
use Slothsoft\Farah\Module\Module;
use stdClass;
use Stringable;
use UnexpectedValueException;

/**
 * AssetArgumentsTest
 *
 * @see AssetArguments
 *
 * @internal
 */
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
final class AssetArgumentsTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(AssetArguments::class), "Failed to load class 'Slothsoft\Farah\Module\Asset\AssetArguments'!");
    }
    
    protected function setUp(): void {
        ServerEnvironment::setCacheDirectory(temp_dir(__CLASS__));
        $directory = dirname(__DIR__, 3) . '/test-files/asset-arguments';
        Module::registerWithXmlManifestAndDefaultAssets('test@caller', $directory);
        Module::registerWithXmlManifestAndDefaultAssets('test@arguments', $directory, makeDefault: false);
    }
    
    #[Test]
    public function testEnumCasesAndDefaultsShareTheCanonicalExecutables(): void {
        $default = $this->lookup('search');
        $this->assertSame('names', $default->getUrlArguments()->get('search-mode'));
        $this->assertSame('{"mode":"names","weight":0.0,"label":null,"query":{"search":{"name":"","price_gt":null,"modes":[]}}}', $this->render('search'));
        
        foreach (['search-mode=names', 'search-mode', 'search-mode=unknown', 'search-mode[]=printings', 'unknown-arg', 'another-unknown-arg'] as $query) {
            $this->assertSame($default, $this->lookup("search?$query"), $query);
        }
        
        $printings = $this->lookup('search?search-mode=printings');
        $this->assertNotSame($default, $printings);
        $this->assertSame('printings', $printings->getUrlArguments()->get('search-mode'));
        $this->assertSame('{"mode":"printings","weight":0.0,"label":null,"query":{"search":{"name":"","price_gt":null,"modes":[]}}}', $this->render('search?search-mode=printings'));
    }
    
    #[Test]
    public function testExplicitArgumentsOverrideManifestDefaults(): void {
        $default = $this->lookup('search-defaults');
        $this->assertSame('printings', $default->getUrlArguments()->get('search-mode'));
        $this->assertSame('0.5', $default->getUrlArguments()->get('weight'));
        $this->assertSame('manifest', $default->getUrlArguments()->get('label'));
        $this->assertSame('{"mode":"printings","weight":0.5,"label":"manifest","query":{"search":{"name":"","price_gt":null,"modes":[]}}}', $this->render('search-defaults'));
        $this->assertSame($default, $this->lookup('search-defaults?search-mode=printings&weight=0.5&label=manifest'));
        
        $override = $this->lookup('search-defaults?search-mode=names&weight=0&label=caller');
        $this->assertNotSame($default, $override);
        $this->assertSame('names', $override->getUrlArguments()->get('search-mode'));
        $this->assertSame('0', $override->getUrlArguments()->get('weight'));
        $this->assertSame('caller', $override->getUrlArguments()->get('label'));
        $this->assertSame('{"mode":"names","weight":0.0,"label":"caller","query":{"search":{"name":"","price_gt":null,"modes":[]}}}', $this->render('search-defaults?search-mode=names&weight=0&label=caller'));
        $this->assertSame($override, $this->lookup('search-defaults?search-mode=names&weight=0.0&label=caller'));
        
        $partial = $this->lookup('search-defaults?search-mode=names');
        $this->assertSame('names', $partial->getUrlArguments()->get('search-mode'));
        $this->assertSame('0.5', $partial->getUrlArguments()->get('weight'));
        $this->assertSame('manifest', $partial->getUrlArguments()->get('label'));
        $this->assertSame('{"mode":"names","weight":0.5,"label":"manifest","query":{"search":{"name":"","price_gt":null,"modes":[]}}}', $this->render('search-defaults?search-mode=names'));
    }
    
    #[Test]
    public function testExplicitEmptyArgumentsOverrideManifestDefaults(): void {
        $empty = $this->lookup('search-defaults?label');
        $this->assertSame('', $empty->getUrlArguments()->get('label'));
        $this->assertSame('{"mode":"printings","weight":0.5,"label":null,"query":{"search":{"name":"","price_gt":null,"modes":[]}}}', $this->render('search-defaults?label'));
        $this->assertSame($empty, $this->lookup('search-defaults?label='));
        $this->assertNotSame($this->lookup('search-defaults'), $empty);
    }
    
    #[Test]
    public function testFloatCanonicalizationAndNullableStrings(): void {
        $zero = $this->lookup('search?weight=0');
        $this->assertSame('0', $zero->getUrlArguments()->get('weight'));
        $this->assertSame($zero, $this->lookup('search?weight=0.0'));
        $this->assertSame($zero, $this->lookup('search?weight=invalid'));
        $this->assertSame($zero, $this->lookup('search'));
        $this->assertNotSame($zero, $this->lookup('search?weight=0.25'));
        $this->assertSame('{"mode":"names","weight":0.25,"label":null,"query":{"search":{"name":"","price_gt":null,"modes":[]}}}', $this->render('search?weight=0.25'));
        
        $empty = $this->lookup('search?label');
        $this->assertSame($zero, $empty);
        $this->assertSame($empty, $this->lookup('search?label='));
        $this->assertSame('', $zero->getUrlArguments()->get('label'));
        $this->assertSame('', $empty->getUrlArguments()->get('label'));
        $this->assertStringStartsWith('label&', (string) $empty->getUrlArguments());
        $this->assertSame('{"mode":"names","weight":0.0,"label":null,"query":{"search":{"name":"","price_gt":null,"modes":[]}}}', $this->render('search?label'));
    }
    
    #[Test]
    #[DataProvider('floatCacheValues')]
    public function testFloatCacheIdentityUsesRuntimePrecision(string $firstInput, string $secondInput): void {
        $firstWeight = (string) (float) $firstInput;
        $secondWeight = (string) (float) $secondInput;
        $first = $this->lookup('search?weight=' . rawurlencode($firstInput));
        $second = $this->lookup('search?weight=' . rawurlencode($secondInput));
        
        $this->assertSame($firstWeight, $first->getUrlArguments()->get('weight'));
        $this->assertSame($secondWeight, $second->getUrlArguments()->get('weight'));
        $this->assertSame($firstWeight === $secondWeight, $first === $second);
    }
    
    /** @return iterable<string, array{string, string}> */
    public static function floatCacheValues(): iterable {
        yield 'nearby floats' => ['1.000000000000001', '1.000000000000002'];
        yield 'distinct floats' => ['1.25', '1.5'];
    }
    
    #[Test]
    public function testNestedFieldsAndEnumListsAreSanitizedBeforeBinding(): void {
        $query = 'search?query[search][name]=%21Alpha%7CBeta+Gamma&query[search][price_gt]=0';
        $ref = "$query&query[search][modes][]=printings&query[search][modes][]=unknown&query[search][modes][bad][]=names&query[search][modes][]=names&query[search][unknown]=x&query[unknown]=y";
        $this->assertSame(['search' => ['modes' => ['printings', 'names'], 'name' => '!Alpha|Beta Gamma', 'price_gt' => '0']], $this->lookup($ref)->getUrlArguments()->get('query'));
        $this->assertSame('{"mode":"names","weight":0.0,"label":null,"query":{"search":{"name":"!Alpha|Beta Gamma","price_gt":0.0,"modes":["Printings","Names"]}}}', $this->render($ref));
        $this->assertSame($this->lookup($ref), $this->lookup("$query&query[search][modes]=printings+unknown+names"));
        
        $omittedField = 'search?query[search][name]=Alpha';
        $nullableField = "$omittedField&query[search][price_gt]=invalid";
        $this->assertSame('{"mode":"names","weight":0.0,"label":null,"query":{"search":{"name":"Alpha","price_gt":null,"modes":[]}}}', $this->render($nullableField));
        $this->assertSame('{"mode":"names","weight":0.0,"label":null,"query":{"search":{"name":"Alpha","price_gt":null,"modes":[]}}}', $this->render($omittedField));
        $this->assertSame($this->lookup($omittedField), $this->lookup($nullableField));
        $this->assertSame($this->lookup($nullableField), $this->lookup("$omittedField&query[search][price_gt]"));
        
        $this->assertSame('{"mode":"names","weight":0.0,"label":null,"query":{"search":{"name":"","price_gt":null,"modes":[]}}}', $this->render('search?query[search]=scalar'));
        $this->assertSame($this->lookup('search'), $this->lookup('search?query[search]=scalar'));
        $this->assertSame($this->lookup('search'), $this->lookup('search?query=scalar'));
        $this->assertSame($this->lookup('search'), $this->lookup('search?query[][name]=ignored'));
    }
    
    #[Test]
    #[DataProvider('nestedDefaultsFirstReferences')]
    public function testNestedDefaultsShareIdentityRegardlessOfLookupOrder(string $firstReference): void {
        $default = $this->lookup($firstReference);
        $this->assertSame(['search' => ['name' => '', 'price_gt' => '']], $default->getUrlArguments()->get('query'));
        $this->assertSame('{"mode":"names","weight":0.0,"label":null,"query":{"search":{"name":"","price_gt":null,"modes":[]}}}', $this->render($firstReference));
        
        foreach (['search', 'search?', 'search?query=scalar', 'search?query[search]=scalar', 'search?query[][name]=ignored', 'search?query[search][name]=&query[search][price_gt]=&query[search][modes][]=unknown'] as $reference) {
            $this->assertSame($default, $this->lookup($reference), $reference);
        }
        $this->assertSame($default, $this->lookup('search?' . $default->getUrlArguments()));
    }
    
    /** @return iterable<string, array{string}> */
    public static function nestedDefaultsFirstReferences(): iterable {
        yield 'missing input first' => ['search'];
        yield 'invalid nested input first' => ['search?query[search]=scalar'];
    }
    
    #[Test]
    public function testRelativeAndAlreadyCanonicalFarahReferencesReachTheBuilder(): void {
        $relative = 'reference?source=custom-sets';
        $absolute = 'reference?source=farah%3A%2F%2Ftest%40caller%2Fcustom-sets';
        $requested = $this->url($absolute);
        $this->assertSame('farah://test@caller/custom-sets', $requested->getQueryArguments()->get('source'));
        $executable = $this->lookup($absolute);
        $this->assertSame($requested->getQueryArguments(), $executable->getUrlArguments());
        $this->assertSame($executable, $this->lookup($relative));
        $this->assertSame('{"source":"farah:\/\/test@caller\/custom-sets"}', $this->render($absolute));
    }
    
    #[Test]
    public function testMissingAndInvalidFarahReferencesUseTheResolvedDefault(): void {
        $default = $this->lookup('reference');
        $this->assertSame('farah://test@caller/default-sets', $default->getUrlArguments()->get('source'));
        $this->assertSame('{"source":"farah:\/\/test@caller\/default-sets"}', $this->render('reference'));
        
        foreach (['?source[]=custom-sets', '?source=https%3A%2F%2Fexample.com', '?source=..%2Finvalid'] as $query) {
            $this->assertSame($default, $this->lookup("reference$query"), $query);
        }
        
        $empty = $this->lookup('reference?source');
        $this->assertNotSame($default, $empty);
        $this->assertSame((string) FarahUrl::createFromReference('', Module::getBaseUrl()), $empty->getUrlArguments()->get('source'));
    }
    
    #[Test]
    public function testAllowAllBindsAcceptedValuesToADynamicMap(): void {
        $this->assertSame('{"dynamic":{"items":["a",""]},"has-dynamic":true,"unknown":"fallback"}', $this->render('dynamic?dynamic[items][]=a&dynamic[items][]'));
        $this->assertSame('{"dynamic":null,"has-dynamic":false,"unknown":"fallback"}', $this->render('dynamic'));
    }
    
    private function url(string $ref): FarahUrl {
        return FarahUrl::createFromReference("farah://test@arguments/$ref");
    }
    
    private function lookup(string $ref): ExecutableInterface {
        return Module::resolveToExecutable($this->url($ref));
    }
    
    private function render(string $ref): string {
        return Module::resolveToResult($this->url($ref))->lookupStringWriter()->toString();
    }
    
    #[Test]
    public function testContextualDefaultsAreResolvedBeforeEveryCacheLookup(): void {
        $sanitizer = new class implements SanitizerInterface {
            public string $address = '123.123.123.123';
            
            public function apply(mixed $value): string {
                return is_string($value)
                    ? $value
                    : $this->address;
            }
            
            public function getDefault(): string {
                return '127.0.0.1';
            }
        };
        $filter = $this->createMock(ParameterFilterStrategyInterface::class);
        $filter->method('isAllowedName')->willReturn(true);
        $filter->method('getValueSanitizers')->willReturn(['ip' => $sanitizer]);
        $filter->expects($this->exactly(2))->method('bindArguments')->willReturnCallback(static fn(array $values): AssetArguments => new AssetArguments($values));
        $builder = $this->createMock(ExecutableBuilderStrategyInterface::class);
        $builder->expects($this->exactly(2))->method('buildExecutableStrategies')->willReturnCallback(
            function (AssetInterface $_context, FarahUrlArguments $args, AssetArgumentsInterface $typed): ExecutableStrategies {
                $this->assertInstanceOf(AssetArguments::class, $typed);
                $this->assertSame($args->get('ip'), $typed->get('ip'));
                return new ExecutableStrategies(new NullResultBuilder());
            }
        );
        $asset = $this->asset($filter, $builder);
        $first = $asset->lookupExecutable();
        $this->assertSame('ip=123.123.123.123', (string) $first->getUrlArguments());
        
        $sanitizer->address = '124.124.124.124';
        $second = $asset->lookupExecutable();
        $this->assertNotSame($first, $second);
        $this->assertSame('ip=124.124.124.124', (string) $second->getUrlArguments());
        $this->assertSame($first, $asset->lookupExecutable($first->getUrlArguments()));
        $this->assertSame($second, $asset->lookupExecutable($second->getUrlArguments()));
    }
    
    #[Test]
    #[DataProvider('scalarValues')]
    public function testScalarLeavesPreserveTheirNativeTypes(mixed $value, string $query): void {
        $sanitizer = $this->createStub(SanitizerInterface::class);
        $sanitizer->method('apply')->willReturn($value);
        $asset = $this->createAsset($sanitizer, $value);
        
        $this->assertSame($query, (string) $asset->lookupExecutable()->getUrlArguments());
    }
    
    /** @return iterable<string, array{mixed, string}> */
    public static function scalarValues(): iterable {
        yield 'integer' => [10, 'value=10'];
        yield 'boolean false' => [false, 'value'];
        yield 'boolean true' => [true, 'value=1'];
        yield 'float uses runtime precision' => [1.000000000000001, 'value=' . rawurlencode((string) 1.000000000000001)];
        yield 'string' => ['a b', 'value=a%20b'];
        yield 'null' => [null, 'value'];
        yield 'nested null' => [['optional' => null], 'value[optional]'];
    }
    
    #[Test]
    public function testNestedIntegersShareIdentityBeforeBinding(): void {
        $sanitizer = new ArraySanitizer(fields: ['limit' => new IntegerSanitizer()]);
        $asset = $this->createAsset($sanitizer, ['limit' => 10]);
        $executable = $asset->lookupExecutable(FarahUrlArguments::createFromQuery('value[limit]=010'));
        
        $this->assertSame('value[limit]=10', (string) $executable->getUrlArguments());
        $this->assertSame($executable, $asset->lookupExecutable($executable->getUrlArguments()));
    }
    
    #[Test]
    public function testStringableValuesRoundTripWithoutLosingTheirNativeType(): void {
        $value = new class implements Stringable {
            public function __toString(): string {
                return '123.123.123.123';
            }
        };
        $sanitizer = $this->createMock(SanitizerInterface::class);
        $sanitizer->expects($this->exactly(2))->method('apply')->willReturnCallback(function (mixed $input) use ($value): Stringable {
            $this->assertTrue($input === null || $input === '123.123.123.123');
            return $value;
        });
        $asset = $this->createAsset($sanitizer, $value);
        $executable = $asset->lookupExecutable();
        
        $this->assertSame('value=123.123.123.123', (string) $executable->getUrlArguments());
        $this->assertSame($executable, $asset->lookupExecutable($executable->getUrlArguments()));
    }
    
    #[Test]
    public function testIntegerBackedEnumsUseTheirBackingValue(): void {
        $sanitizer = new class implements SanitizerInterface {
            public function apply(mixed $value): EArgumentNumber {
                return EArgumentNumber::tryFrom((int) $value) ?? $this->getDefault();
            }
            
            public function getDefault(): EArgumentNumber {
                return EArgumentNumber::Ten;
            }
        };
        $asset = $this->createAsset($sanitizer, EArgumentNumber::Ten);
        $executable = $asset->lookupExecutable(FarahUrlArguments::createFromQuery('value=010'));
        
        $this->assertSame('value=10', (string) $executable->getUrlArguments());
        $this->assertSame($executable, $asset->lookupExecutable());
        $this->assertSame($executable, $asset->lookupExecutable($executable->getUrlArguments()));
    }
    
    #[Test]
    #[DataProvider('unsupportedValues')]
    public function testUnsupportedNestedValuesFailBeforeBinding(mixed $value): void {
        $sanitizer = $this->createStub(SanitizerInterface::class);
        $sanitizer->method('apply')->willReturn(['child' => $value]);
        $filter = $this->createMock(ParameterFilterStrategyInterface::class);
        $filter->method('getValueSanitizers')->willReturn(['value' => $sanitizer]);
        $filter->expects($this->never())->method('bindArguments');
        $builder = $this->createMock(ExecutableBuilderStrategyInterface::class);
        $builder->expects($this->never())->method('buildExecutableStrategies');
        $asset = $this->asset($filter, $builder);
        
        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage("Cannot serialize query argument 'child' of type " . get_debug_type($value));
        $asset->lookupExecutable();
    }
    
    /** @return iterable<string, array{mixed}> */
    public static function unsupportedValues(): iterable {
        yield 'ordinary object' => [new stdClass()];
        yield 'unit enum' => [EArgumentUnit::Unsupported];
    }
    
    private function createAsset(SanitizerInterface $sanitizer, mixed $expected): Asset {
        $filter = $this->createMock(ParameterFilterStrategyInterface::class);
        $filter->method('isAllowedName')->willReturn(true);
        $filter->method('getValueSanitizers')->willReturn(['value' => $sanitizer]);
        $dto = new AssetArguments(['value' => $expected]);
        $filter->expects($this->once())->method('bindArguments')->with($this->identicalTo(['value' => $expected]))->willReturn($dto);
        $builder = $this->createMock(ExecutableBuilderStrategyInterface::class);
        $builder->expects($this->once())->method('buildExecutableStrategies')
            ->with($this->isInstanceOf(Asset::class), $this->isInstanceOf(FarahUrlArguments::class), $this->identicalTo($dto))
            ->willReturn(new ExecutableStrategies(new NullResultBuilder()));
        return $this->asset($filter, $builder);
    }
    
    private function asset(ParameterFilterStrategyInterface $filter, ExecutableBuilderStrategyInterface $builder): Asset {
        return new Asset(
            $this->createStub(ManifestInterface::class),
            LeanElement::createOneFromArray('asset', []),
            FarahUrlPath::createFromString('/normalized'),
            new AssetStrategies($builder, new NullPathResolver(), $filter, new NullParameterSupplier(), new NullInstruction(), new NullReferenceResolver())
        );
    }
}

enum EArgumentNumber: int {
    case Ten = 10;
}

enum EArgumentUnit {
    case Unsupported;
}

