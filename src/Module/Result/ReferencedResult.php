<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Result;

use Slothsoft\Core\IO\Writable\ChunkWriterInterface;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Core\IO\Writable\FileWriterInterface;
use Slothsoft\Core\IO\Writable\StreamWriterInterface;
use Slothsoft\Core\IO\Writable\StringWriterInterface;
use Slothsoft\Farah\FarahUrl\FarahUrl;

/**
 * A local selection sharing the resolved target's writers and metadata.
 *
 * @internal
 */
final readonly class ReferencedResult implements ResultInterface {
    
    public function __construct(private FarahUrl $url, private ResultInterface $target) {
    }
    
    public function createUrl(): FarahUrl {
        return $this->url;
    }
    
    public function createRealUrl(): FarahUrl {
        return $this->target->createRealUrl();
    }
    
    public function lookupStringWriter(): StringWriterInterface {
        return $this->target->lookupStringWriter();
    }
    
    public function lookupStreamWriter(): StreamWriterInterface {
        return $this->target->lookupStreamWriter();
    }
    
    public function lookupFileWriter(): FileWriterInterface {
        return $this->target->lookupFileWriter();
    }
    
    public function lookupDOMWriter(): DOMWriterInterface {
        return $this->target->lookupDOMWriter();
    }
    
    public function lookupChunkWriter(): ChunkWriterInterface {
        return $this->target->lookupChunkWriter();
    }
    
    public function lookupFileStatistics(): array {
        return $this->target->lookupFileStatistics();
    }
    
    public function lookupFileChangeTime(): int {
        return $this->target->lookupFileChangeTime();
    }
    
    public function lookupFileSize(): int {
        return $this->target->lookupFileSize();
    }
    
    public function lookupFileName(): string {
        return $this->target->lookupFileName();
    }
    
    public function lookupMimeType(): string {
        return $this->target->lookupMimeType();
    }
    
    public function lookupCharset(): string {
        return $this->target->lookupCharset();
    }
    
    public function lookupHash(): string {
        return $this->target->lookupHash();
    }
    
    public function lookupIsBufferable(): bool {
        return $this->target->lookupIsBufferable();
    }
}
