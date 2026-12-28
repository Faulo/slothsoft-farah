<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Result\StreamBuilderStrategy;

use RuntimeException;

use Slothsoft\Core\IO\Writable\Adapter\ChunkWriterFromFileWriter;
use Slothsoft\Core\IO\Writable\Adapter\DOMWriterFromFileWriter;
use Slothsoft\Core\IO\Writable\Adapter\StreamWriterFromFileWriter;
use Slothsoft\Core\IO\Writable\Adapter\StringWriterFromFileWriter;
use Slothsoft\Core\IO\Writable\ChunkWriterInterface;
use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Core\IO\Writable\FileWriterInterface;
use Slothsoft\Core\IO\Writable\StreamWriterInterface;
use Slothsoft\Core\IO\Writable\StringWriterInterface;
use Slothsoft\Core\MimeTypeDictionary;
use Slothsoft\Farah\Module\Result\ResultInterface;
use SplFileInfo;

/**
 * Stream builder strategy for file info result streams.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 */
final readonly class FileInfoStreamBuilder implements StreamBuilderStrategyInterface, FileWriterInterface {
    
    private SplFileInfo $file;
    
    private ?string $fileName;
    
    private function exists(): bool {
        return file_exists((string) $this->file);
    }
    
    public function __construct(SplFileInfo $file, ?string $fileName = null) {
        $this->file = $file;
        $this->fileName = $fileName;
    }
    
    public function buildStreamMimeType(ResultInterface $context): string {
        return MimeTypeDictionary::guessMime(pathinfo($this->buildStreamFileName($context), PATHINFO_EXTENSION));
    }
    
    public function buildStreamCharset(ResultInterface $context): string {
        return 'UTF-8';
    }
    
    public function buildStreamFileName(ResultInterface $context): string {
        return $this->fileName ?? $this->file->getFilename();
    }
    
    public function buildStreamFileStatistics(ResultInterface $context): array {
        if ($this->exists()) {
            $stat = @stat((string) $this->file);
            if ($stat === false) {
                throw new RuntimeException(sprintf('Failed to read file statistics for "%s".', $this->file));
            }
            return $stat;
        }
        
        return [];
    }
    
    public function buildStreamHash(ResultInterface $context): string {
        if (! $this->exists()) {
            return '';
        }
        $hash = @md5_file((string) $this->file);
        if ($hash === false) {
            throw new RuntimeException(sprintf('Failed to hash asset file "%s".', $this->file));
        }
        return $hash;
    }
    
    public function buildStreamIsBufferable(ResultInterface $context): bool {
        return $this->exists();
    }
    
    public function buildStreamWriter(ResultInterface $context): StreamWriterInterface {
        return new StreamWriterFromFileWriter($this);
    }
    
    public function buildFileWriter(ResultInterface $context): FileWriterInterface {
        return $this;
    }
    
    public function buildDOMWriter(ResultInterface $context): DOMWriterInterface {
        return new DOMWriterFromFileWriter($this, (string) $context->createRealUrl());
    }
    
    public function buildChunkWriter(ResultInterface $context): ChunkWriterInterface {
        return new ChunkWriterFromFileWriter($this);
    }
    
    public function buildStringWriter(ResultInterface $context): StringWriterInterface {
        return new StringWriterFromFileWriter($this);
    }
    
    public function toFile(): SplFileInfo {
        return $this->file;
    }
}

