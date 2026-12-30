<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Configuration;

use BackedEnum;
use ReflectionClass;
use ReflectionException;
use ReflectionNamedType;
use Slothsoft\Farah\Module\Module;
use TypeError;
use UnexpectedValueException;
use ValueError;

/** @internal */
final class ConfigurationInjector {
    /**
     * @template T of object
     * @param class-string<T> $class
     * @return T
     * @throws ReflectionException
     */
    public static function create(string $class): object {
        $constructor = (new ReflectionClass($class))->getConstructor();
        $arguments = [];
        foreach ($constructor?->getParameters() ?? [] as $parameter) {
            $attribute = $parameter->getAttributes(InjectConfig::class)[0] ?? null;
            if ($attribute === null) {
                continue;
            }
            $path = $attribute->newInstance()->path;
            $value = Module::getConfig($path);
            $type = $parameter->getType();
            $enum = $type instanceof ReflectionNamedType
                ? $type->getName()
                : null;
            if ($enum !== null && is_a($enum, BackedEnum::class, true) && $value !== null) {
                try {
                    $value = self::enumValue($enum, $value);
                } catch (TypeError|ValueError $error) {
                    throw new UnexpectedValueException("Invalid value for '$path' in $class, expected $enum.", 0, $error);
                }
            }
            $arguments[$parameter->name] = $value;
        }
        return new $class(...$arguments);
    }
    
    /** @param class-string<BackedEnum> $enum */
    private static function enumValue(string $enum, string|int $value): BackedEnum {
        return $enum::from($value);
    }
}
