<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\API;

use Slothsoft\FarahTesting\Module\AbstractXmlManifestTest;

/**
 * AssetsManifestTest
 *
 * @see \Slothsoft\Farah\Module\Manifest\Manifest
 * @see \Slothsoft\Farah\Schema\SchemaLocator
 * @see farah://slothsoft@farah/schema/module/1.1
 *
 * @internal
 */
final class AssetsManifestTest extends AbstractXmlManifestTest {
    
    protected static function getManifestDirectory(): string {
        return dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'assets';
    }
}
