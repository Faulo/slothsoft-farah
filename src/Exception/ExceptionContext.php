<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Exception;

use DOMDocument;
use DOMElement;
use ErrorException;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Manifest\Manifest;
use Slothsoft\Farah\Module\Manifest\ManifestInterface;
use Slothsoft\Farah\Module\Result\ResultInterface;
use Throwable;

/**
 * Serializes exception metadata into DOM for Farah error responses.
 *
 * @author Daniel Schulz
 * @since 2018-02-21
 */
final class ExceptionContext implements DOMWriterInterface {
    
    /**
     * @param array<array-key, mixed> $data
     */
    public static function append(Throwable $exception, array $data = []): self {
        $context = ExceptionContextRegistry::get($exception, static fn() => new self($exception));
        $context->addData($data);
        return $context;
    }
    
    /** @var array<string, string> */
    private readonly array $attributes;
    
    private readonly ?self $previous;
    
    /** @var array<array-key, mixed> */
    private array $data = [];
    
    private function __construct(Throwable $ownerException) {
        $name = get_class($ownerException);
        
        if ($ownerException instanceof ErrorException) {
            $code = $ownerException->getSeverity();
            $constList = array_flip(array_slice(get_defined_constants(true)['Core'], 0, 15, true));
            if (isset($constList[$code])) {
                $name .= "[$constList[$code]]";
            }
        }
        
        $this->attributes = [
            'name' => $name,
            'code' => (string) $ownerException->getCode(),
            'file' => $ownerException->getFile(),
            'line' => (string) $ownerException->getLine(),
            'message' => $ownerException->getMessage(),
            'trace' => $ownerException->getTraceAsString()
        ];
        $previous = $ownerException->getPrevious();
        $this->previous = $previous === null
            ? null
            : self::append($previous);
    }
    
    /**
     * @param array<array-key, mixed> $data
     */
    public function addData(array $data): void {
        $this->data += $data;
    }
    
    public function getModule(): ?ManifestInterface {
        return $this->data['module'] ?? null;
    }
    
    public function getAsset(): ?AssetInterface {
        return $this->data['asset'] ?? null;
    }
    
    public function getResult(): ?ResultInterface {
        return $this->data['result'] ?? null;
    }
    
    public function getClass(): ?string {
        return $this->data['class'] ?? null;
    }
    
    public function toElement(DOMDocument $targetDoc): DOMElement {
        $element = $targetDoc->createElementNS(DOMHelper::NS_FARAH_MODULE, Manifest::TAG_ERROR);
        foreach ($this->attributes as $name => $value) {
            $element->setAttribute($name, $value);
        }
        
        if ($module = $this->getModule()) {
            $element->setAttribute('module', (string) $module->createUrl());
        }
        if ($asset = $this->getAsset()) {
            $element->setAttribute('asset', (string) $asset->createUrl());
        }
        if ($result = $this->getResult()) {
            $element->setAttribute('result', (string) $result->createUrl());
        }
        if ($class = $this->getClass()) {
            $element->setAttribute('class', $class);
        }
        
        if ($this->previous !== null) {
            $element->appendChild($this->previous->toElement($targetDoc));
        }
        
        return $element;
    }
    
    public function toDocument(): DOMDocument {
        $targetDoc = new DOMDocument();
        try {
            if (@file_exists('farah://slothsoft@farah/xsl/error')) {
                $targetDoc->appendChild($targetDoc->createProcessingInstruction('xml-stylesheet', 'type="text/xsl" href="/slothsoft@farah/xsl/error"'));
            }
        } catch (Throwable) {
            // we don't really care if it doesn't tho
        }
        $targetDoc->appendChild($this->toElement($targetDoc));
        return $targetDoc;
    }
}
