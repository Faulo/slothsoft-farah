<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\API;

use Slothsoft\Farah\FarahUrl\FarahUrlAuthority;
use Slothsoft\FarahTesting\Module\AbstractModuleTest;

/**
 * AssetsModuleTest
 *
 * @see \Slothsoft\Farah\Module\Module
 * @see \Slothsoft\Farah\Module\Manifest\Manifest
 * @see farah://slothsoft@farah/
 *
 * @internal
 */
final class AssetsModuleTest extends AbstractModuleTest {
    
    protected static function getManifestAuthority(): FarahUrlAuthority {
        return FarahUrlAuthority::createFromVendorAndModule('slothsoft', 'farah');
    }
}