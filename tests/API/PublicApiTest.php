<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\API;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use ReflectionException;
use ReflectionIntersectionType;
use ReflectionMethod;
use ReflectionNamedType;
use ReflectionProperty;
use ReflectionType;
use ReflectionUnionType;
use Slothsoft\Farah\FarahUrl\FarahUrlPool;
use Slothsoft\Farah\Internal\SitemapWriter;
use Slothsoft\Farah\Module\Asset\Asset;
use Slothsoft\Farah\Module\DOMWriter\EmbedIncludesDOMWriter;
use Slothsoft\Farah\Module\Executable\Executable;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\TransformationResultBuilder;
use Slothsoft\Farah\Module\Manifest\AssetBuilderStrategy\AssetStrategyRegistry;
use Slothsoft\Farah\Module\Manifest\Manifest;
use Slothsoft\Farah\Module\Manifest\ManifestVocabulary;
use Slothsoft\Farah\Module\Module;
use Slothsoft\Farah\Module\Result\Result;
use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\DOMWriterStreamBuilder;
use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\FileWriterStreamBuilder;
use Slothsoft\Farah\RequestStrategy\LookupAssetStrategy;

/**
 * PublicApiTest
 *
 * @see Manifest
 * @see ManifestVocabulary
 *
 * @internal
 */
final class PublicApiTest extends TestCase {
    
    /**
     * @return iterable<class-string, ReflectionClass<object>>
     * @throws ReflectionException
     */
    private function sourceTypes(): iterable {
        $root = dirname(__DIR__, 2) . '/src/';
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
        foreach ($files as $file) {
            if ($file->getExtension() !== 'php' || $file->getFilename() === 'bootstrap.php') {
                continue;
            }
            $relative = substr($file->getPathname(), strlen($root), -4);
            $name = 'Slothsoft\Farah\\' . str_replace('/', '\\', $relative);
            if (! class_exists($name) && ! interface_exists($name) && ! trait_exists($name)) {
                $this->fail("Cannot load $name from $relative.php");
            }
            yield $name => new ReflectionClass($name);
        }
    }
    
    /** @throws ReflectionException */
    #[Test]
    #[RunInSeparateProcess]
    public function testResolutionStateHasAnExplicitOwner(): void {
        $mutable = [
            FarahUrlPool::class => ['values'],
            Module::class => ['defaultModule'],
            AssetStrategyRegistry::class => ['services'],
            Manifest::class => ['rootElement'],
            Asset::class => ['assetChildren', 'resolvingChildren'],
            Executable::class => ['referencedExecutable', 'useInstructions', 'linkInstructions'],
            Result::class => ['stringWriter', 'streamWriter', 'fileWriter', 'domWriter', 'chunkWriter', 'hash', 'mimeType', 'charset', 'isBufferable', 'fileStat', 'fileName'],
            SitemapWriter::class => ['document'],
            EmbedIncludesDOMWriter::class => ['document'],
            DOMWriterStreamBuilder::class => ['document', 'namespace', 'extension'],
            FileWriterStreamBuilder::class => ['file'],
            // Translation selection is still configured globally.
            TransformationResultBuilder::class => ['translateResult', 'decorateResult', 'cacheResult', 'translateDictionaryAlpha', 'translateDictionary']
        ];
        foreach ($this->sourceTypes() as $name => $class) {
            $area = explode('\\', $name)[2];
            if (! in_array($area, ['FarahUrl', 'Module', 'Internal', 'RequestStrategy', 'ResponseStrategy'], true)) {
                continue;
            }
            foreach ($class->getProperties() as $property) {
                if ($property->getDeclaringClass()->name !== $name || $property->isReadOnly()) {
                    continue;
                }
                $static = $name === FarahUrlPool::class || ($name === TransformationResultBuilder::class && str_starts_with($property->name, 'translateDictionary'));
                $this->assertSame($static, $property->isStatic(), "$name::$property->name has the wrong lifetime");
                $this->assertContains($property->name, $mutable[$name] ?? [], "$name::$property->name must be readonly");
            }
            foreach ($class->getMethods() as $method) {
                if ($method->getDeclaringClass()->name !== $name || $method->getStaticVariables() === []) {
                    continue;
                }
                $this->assertContains("$name::$method->name", [Module::class . '::getInstance', LookupAssetStrategy::class . '::hrefBase']);
            }
            if (($area === 'FarahUrl' && $name !== FarahUrlPool::class) || str_ends_with($name, 'Strategies') || str_ends_with($name, 'InstructionCollection') || str_ends_with($name, 'Arguments')) {
                $this->assertTrue($class->isReadOnly(), "$name must be readonly");
            }
        }
    }
    
    /** @throws ReflectionException */
    #[Test]
    #[RunInSeparateProcess]
    public function testPublicSignaturesDoNotExposeInternalTypes(): void {
        $internal = [];
        $public = [];
        foreach ($this->sourceTypes() as $name => $class) {
            if (str_contains((string) $class->getDocComment(), '@internal')) {
                $internal[$name] = true;
            } else {
                $public[$name] = $class;
            }
        }
        
        $this->assertArrayHasKey(Manifest::class, $internal);
        $this->assertArrayHasKey(ManifestVocabulary::class, $public);
        foreach ($public as $class) {
            foreach ($this->signatureTypes($class) as $member => $type) {
                $this->assertArrayNotHasKey($type, $internal, "$class->name$member exposes internal type $type");
            }
        }
    }
    
    /**
     * @param ReflectionClass<object> $class
     * @return iterable<string, string>
     */
    private function signatureTypes(ReflectionClass $class): iterable {
        $parent = $class->getParentClass();
        if ($parent) {
            yield '' => $parent->name;
        }
        foreach ($class->getInterfaceNames() as $interface) {
            yield '' => $interface;
        }
        foreach ($class->getProperties(ReflectionProperty::IS_PUBLIC | ReflectionProperty::IS_PROTECTED) as $property) {
            yield from $this->namedTypes('::$' . $property->name, $property->getType());
        }
        foreach ($class->getMethods(ReflectionMethod::IS_PUBLIC | ReflectionMethod::IS_PROTECTED) as $method) {
            yield from $this->namedTypes("::$method->name()", $method->getReturnType());
            foreach ($method->getParameters() as $parameter) {
                yield from $this->namedTypes("::$method->name(\$$parameter->name)", $parameter->getType());
            }
        }
    }
    
    /** @return iterable<string, string> */
    private function namedTypes(string $member, ?ReflectionType $type): iterable {
        if ($type instanceof ReflectionNamedType && ! $type->isBuiltin()) {
            yield $member => $type->getName();
        } elseif ($type instanceof ReflectionUnionType || $type instanceof ReflectionIntersectionType) {
            foreach ($type->getTypes() as $part) {
                yield from $this->namedTypes($member, $part);
            }
        }
    }
}
