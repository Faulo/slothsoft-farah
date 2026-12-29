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
use Slothsoft\Farah\Module\Manifest\Manifest;
use Slothsoft\Farah\Module\Manifest\ManifestVocabulary;

/**
 * PublicApiTest
 *
 * @see Manifest
 * @see ManifestVocabulary
 *
 * @internal
 */
final class PublicApiTest extends TestCase {
    
    /** @throws ReflectionException */
    #[Test]
    #[RunInSeparateProcess]
    public function testPublicSignaturesDoNotExposeInternalTypes(): void {
        $internal = [];
        $public = [];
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
            $class = new ReflectionClass($name);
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
