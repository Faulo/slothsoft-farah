<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Result\StreamBuilderStrategy;

use Slothsoft\Core\IO\Writable\ChunkWriterInterface;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Core\IO\Writable\FileWriterInterface;
use Slothsoft\Core\IO\Writable\StreamWriterInterface;
use Slothsoft\Core\IO\Writable\StringWriterInterface;
use Slothsoft\Farah\Module\Result\ResultInterface;

/**
 * Builds writer representations and file metadata for an executable result.
 *
 * @author Daniel Schulz
 */
interface StreamBuilderStrategyInterface {
    
    /**
     * Build a writer that exposes the result as a string.
     */
    public function buildStringWriter(ResultInterface $context): StringWriterInterface;
    
    /**
     * Build a writer that exposes the result as a PHP stream.
     */
    public function buildStreamWriter(ResultInterface $context): StreamWriterInterface;
    
    /**
     * Build a writer that exposes the result as a file.
     */
    public function buildFileWriter(ResultInterface $context): FileWriterInterface;
    
    /**
     * Build a writer that yields the result in chunks.
     */
    public function buildChunkWriter(ResultInterface $context): ChunkWriterInterface;
    
    /**
     * Build a writer that exposes the result as a DOM document.
     * Writers parsing Farah assets use the resolved URL without its stream identifier as the document URI.
     */
    public function buildDOMWriter(ResultInterface $context): DOMWriterInterface;
    
    /**
     * Determine the available stat-style metadata for the result.
     *
     * @return array{mtime?: int, size?: int, ...<array-key, int>}
     */
    public function buildStreamFileStatistics(ResultInterface $context): array;
    
    /**
     * Determine the filename associated with the result.
     */
    public function buildStreamFileName(ResultInterface $context): string;
    
    /**
     * Determine the MIME type of the result.
     */
    public function buildStreamMimeType(ResultInterface $context): string;
    
    /**
     * Determine the character set, or return an empty string when it is not applicable.
     */
    public function buildStreamCharset(ResultInterface $context): string;
    
    /**
     * Determine a content hash, or return an empty string when it cannot be determined.
     */
    public function buildStreamHash(ResultInterface $context): string;
    
    /**
     * Determine whether intermediate consumers may buffer the result instead of flushing immediately.
     */
    public function buildStreamIsBufferable(ResultInterface $context): bool;
}

