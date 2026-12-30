<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use DOMDocument;
use DOMElement;
use DOMException;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Core\IO\Writable\Traits\DOMWriterElementFromDocumentTrait;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use stdClass;

/** @internal */
final readonly class ConfigDOMWriter implements DOMWriterInterface {
    use DOMWriterElementFromDocumentTrait;
    
    public function __construct(private FarahUrl $url, private stdClass $settings) {
    }
    
    /** @throws DOMException */
    public function toDocument(): DOMDocument {
        $document = new DOMDocument();
        $document->documentURI = (string) $this->url;
        $document->appendChild(self::element($document, $this->settings, 'config'));
        return $document;
    }
    
    /** @throws DOMException */
    private static function element(DOMDocument $document, mixed $value, ?string $tag = null): DOMElement {
        $element = $document->createElement(match (true) {
            $tag !== null => $tag,
            $value instanceof stdClass => 'map',
            is_array($value) => 'list',
            is_bool($value) => 'boolean',
            is_int($value) => 'integer',
            is_float($value) => 'float',
            $value === null => 'null',
            default => 'string'
        });
        if ($value instanceof stdClass) {
            foreach (get_object_vars($value) as $name => $child) {
                $entry = self::element($document, $child);
                $entry->setAttribute('name', (string) $name);
                $element->appendChild($entry);
            }
        } elseif (is_array($value)) {
            foreach ($value as $child) {
                $element->appendChild(self::element($document, $child));
            }
        } elseif ($value !== null) {
            $text = match ($value) {
                true => 'true',
                false => 'false',
                default => (string) $value
            };
            $element->appendChild($document->createTextNode($text));
        }
        return $element;
    }
}
