<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Configuration;

use DOMDocument;
use DOMElement;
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
    
    public function toDocument(): DOMDocument {
        $this->frozen = true;
        $document = new DOMDocument();
        $document->appendChild(self::element($document, 'config', $this->settings));
        return $document;
    }
    
    private static function element(DOMDocument $document, string $name, mixed $value): DOMElement {
        $element = $document->createElement($name);
        if ($value instanceof stdClass) {
            $element->setAttribute('type', 'map');
            foreach (get_object_vars($value) as $key => $child) {
                $entry = self::element($document, 'entry', $child);
                $entry->setAttribute('key', (string) $key);
                $element->appendChild($entry);
            }
        } elseif (is_array($value)) {
            $element->setAttribute('type', 'list');
            foreach ($value as $child) {
                $element->appendChild(self::element($document, 'item', $child));
            }
        } elseif ($value === null) {
            $element->setAttribute('type', 'null');
        } else {
            $element->setAttribute('type', match (true) {
                is_bool($value) => 'boolean',
                is_int($value) => 'integer',
                is_float($value) => 'float',
                default => 'string'
            });
            $text = match ($value) {
                true => 'true',
                false => 'false',
                default => (string) $value
            };
            $element->appendChild($document->createTextNode($text));
        }
        return $element;
    }
    
    private static function toValue(mixed $value): mixed {
        return $value instanceof stdClass || is_array($value)
            ? array_map(self::toValue(...), (array) $value)
            : $value;
    }
}
