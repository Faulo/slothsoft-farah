<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Http;

use Psr\Http\Message\StreamInterface;

/**
 * Encodes and decodes HTTP message streams using a named coding.
 */
interface CodingInterface {
    
    /**
     * Return the name used to identify this coding in HTTP headers.
     */
    public function getHttpName(): string;
    
    /**
     * Report whether this coding can encode streams.
     */
    public function hasEncodingFilter(): bool;
    
    /**
     * Wrap the supplied stream with the encoding filter.
     */
    public function encodeStream(StreamInterface $stream): StreamInterface;
    
    /**
     * Report whether this coding can decode streams.
     */
    public function hasDecodingFilter(): bool;
    
    /**
     * Wrap the supplied stream with the decoding filter.
     */
    public function decodeStream(StreamInterface $stream): StreamInterface;
}

