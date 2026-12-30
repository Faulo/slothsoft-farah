<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Configuration;

use LogicException;
use OutOfBoundsException;
use stdClass;
use Symfony\Component\Yaml\Yaml;
use UnexpectedValueException;

/** @internal */
final class Configuration {
    private stdClass $settings;
    
    private bool $frozen = false;
    
    public function __construct() {
        $this->settings = new stdClass();
    }
    
    public function load(string $assetDirectory): void {
        $file = $assetDirectory . DIRECTORY_SEPARATOR . 'config.yaml';
        if (! is_file($file)) {
            return;
        }
        if ($this->frozen) {
            throw new LogicException("Register $file before reading module configuration.");
        }
        // Preserve the distinction between empty mappings and empty lists.
        $settings = Yaml::parseFile($file, Yaml::PARSE_OBJECT_FOR_MAP | Yaml::PARSE_EXCEPTION_ON_INVALID_TYPE);
        if (! $settings instanceof stdClass) {
            throw new UnexpectedValueException("Expected a mapping in $file.");
        }
        $this->merge($this->settings, $settings);
    }
    
    private function merge(stdClass $target, stdClass $source): void {
        foreach (get_object_vars($source) as $key => $value) {
            if ($value instanceof stdClass && ($target->$key ?? null) instanceof stdClass) {
                $this->merge($target->$key, $value);
            } else {
                $target->$key = $value;
            }
        }
    }
    
    public function get(string $path): mixed {
        $this->frozen = true;
        $value = $this->settings;
        foreach (explode('.', $path) as $key) {
            if (! $value instanceof stdClass || ! property_exists($value, $key)) {
                throw new OutOfBoundsException("Unknown configuration path '$path'.");
            }
            $value = $value->$key;
        }
        return self::toValue($value);
    }
    
    /** Freeze settings and preserve the distinction between maps and lists for structured consumers. */
    public function snapshot(): stdClass {
        $this->frozen = true;
        return self::copyMap($this->settings);
    }
    
    private static function copyMap(stdClass $map): stdClass {
        return (object) array_map(self::copyValue(...), get_object_vars($map));
    }
    
    private static function copyValue(mixed $value): mixed {
        return match (true) {
            $value instanceof stdClass => self::copyMap($value),
            is_array($value) => array_map(self::copyValue(...), $value),
            default => $value
        };
    }
    
    private static function toValue(mixed $value): mixed {
        return $value instanceof stdClass || is_array($value)
            ? array_map(self::toValue(...), (array) $value)
            : $value;
    }
}
