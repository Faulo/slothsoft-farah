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
 * Stream builder strategy for file writer result streams.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 */
final class FileWriterStreamBuilder implements FileWriterInterface, StreamBuilderStrategyInterface {
    
    private readonly FileWriterInterface $writer;
    
    private readonly string $fileName;
    
    public function __construct(FileWriterInterface $writer, string $fileName) {
        $this->writer = $writer;
        $this->fileName = $fileName;
    }
    
    private SplFileInfo $file;
    
    public function toFile(): SplFileInfo {
        return $this->file ??= $this->writer->toFile();
    }
    
    public function buildStreamMimeType(ResultInterface $context): string {
        return MimeTypeDictionary::guessMime(pathinfo($this->fileName, PATHINFO_EXTENSION));
    }
    
    public function buildStreamCharset(ResultInterface $context): string {
        return 'UTF-8';
    }
    
    public function buildStreamFileName(ResultInterface $context): string {
        return $this->fileName;
    }
    
    public function buildStreamFileStatistics(ResultInterface $context): array {
        $file = $this->toFile();
        $stat = @stat((string) $file);
        if ($stat === false) {
            throw new RuntimeException(sprintf('Failed to read file statistics for "%s".', $file));
        }
        return $stat;
    }
    
    public function buildStreamHash(ResultInterface $context): string {
        $file = $this->toFile();
        $hash = @md5_file((string) $file);
        if ($hash === false) {
            throw new RuntimeException(sprintf('Failed to hash asset file "%s".', $file));
        }
        return $hash;
    }
    
    public function buildStreamIsBufferable(ResultInterface $context): bool {
        return true;
    }
    
    public function buildStreamWriter(ResultInterface $context): StreamWriterInterface {
        return $this->writer instanceof StreamWriterInterface
            ? $this->writer
            : new StreamWriterFromFileWriter($this->writer);
    }
    
    public function buildFileWriter(ResultInterface $context): FileWriterInterface {
        return $this->writer;
    }
    
    public function buildDOMWriter(ResultInterface $context): DOMWriterInterface {
        return $this->writer instanceof DOMWriterInterface
            ? $this->writer
            : new DOMWriterFromFileWriter($this->writer, (string) $context->createRealUrl());
    }
    
    public function buildChunkWriter(ResultInterface $context): ChunkWriterInterface {
        return $this->writer instanceof ChunkWriterInterface
            ? $this->writer
            : new ChunkWriterFromFileWriter($this->writer);
    }
    
    public function buildStringWriter(ResultInterface $context): StringWriterInterface {
        return $this->writer instanceof StringWriterInterface
            ? $this->writer
            : new StringWriterFromFileWriter($this->writer);
    }
}
