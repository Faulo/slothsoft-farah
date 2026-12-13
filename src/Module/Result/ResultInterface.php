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
 * Exposes a resolved executable stream as writers and file metadata.
 *
 * @author Daniel Schulz
 */
interface ResultInterface {
    
    /**
     * Return the Farah URL identifying this executable result and its stream.
     */
    public function createUrl(): FarahUrl;
    
    /**
     * Return the result URL after following manifest references.
     */
    public function createRealUrl(): FarahUrl;
    
    /**
     * Resolve a writer that exposes the result as a string.
     */
    public function lookupStringWriter(): StringWriterInterface;
    
    /**
     * Resolve a writer that exposes the result as a PHP stream.
     */
    public function lookupStreamWriter(): StreamWriterInterface;
    
    /**
     * Resolve a writer that exposes the result as a file.
     */
    public function lookupFileWriter(): FileWriterInterface;
    
    /**
     * Resolve a writer that exposes the result as a DOM document.
     */
    public function lookupDOMWriter(): DOMWriterInterface;
    
    /**
     * Resolve a writer that yields the result in chunks.
     */
    public function lookupChunkWriter(): ChunkWriterInterface;
    
    /**
     * Return available stat-style metadata for this result.
     *
     * @return array{mtime?: int, size?: int, ...<array-key, int>}
     */
    public function lookupFileStatistics(): array;
    
    /**
     * Return the last-change timestamp, or zero when it is unavailable.
     */
    public function lookupFileChangeTime(): int;
    
    /**
     * Return the result size, or zero when the size is unavailable or negative.
     */
    public function lookupFileSize(): int;
    
    /**
     * Return the filename associated with this result.
     */
    public function lookupFileName(): string;
    
    /**
     * Return the MIME type of this result.
     */
    public function lookupMimeType(): string;
    
    /**
     * Return the character set, or an empty string when it is not applicable.
     */
    public function lookupCharset(): string;
    
    /**
     * Return a content hash, or an empty string when it cannot be determined.
     */
    public function lookupHash(): string;
    
    /**
     * Report whether intermediate consumers may buffer this result instead of flushing immediately.
     */
    public function lookupIsBufferable(): bool;
}

