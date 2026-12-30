<?php
declare(strict_types = 1);

namespace Slothsoft\Farah;

use Slothsoft\Core\IO\Psr7\ChunkedFilteredStreamFactory;
use Slothsoft\Core\IO\Psr7\ZlibFilteredStreamFactory;
use Slothsoft\Core\StreamWrapper\StreamWrapperRegistrar;
use Slothsoft\Farah\Http\ContentCoding;
use Slothsoft\Farah\Http\TransferCoding;
use Slothsoft\Farah\Module\Module;
use Slothsoft\Farah\StreamWrapper\FarahStreamWrapperFactory;
StreamWrapperRegistrar::registerStreamWrapper('farah', new FarahStreamWrapperFactory());

ContentCoding::registerEncodingFilter('gzip', new ZlibFilteredStreamFactory(ZLIB_ENCODING_GZIP));
ContentCoding::registerEncodingFilter('deflate', new ZlibFilteredStreamFactory(ZLIB_ENCODING_DEFLATE));

TransferCoding::registerEncodingFilter('chunked-disabled', new ChunkedFilteredStreamFactory());

Module::registerWithXmlManifestAndDefaultAssets('slothsoft@farah', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'assets');
