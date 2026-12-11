<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\FarahUrl;

use Ds\Hashable;
use Slothsoft\Farah\Exception\IncompleteUrlException;
use Slothsoft\Farah\Exception\MalformedUrlException;

/**
 * Immutable value object for the vendor and module authority of a Farah URL.
 *
 * @author Daniel Schulz
 * @since 2018-03-01
 */
final readonly class FarahUrlAuthority implements Hashable {
    
    public static function createFromVendorAndModule(string $vendor, string $module): FarahUrlAuthority {
        $id = FarahUrl::SCHEME_DEFAULT . '://' . $vendor . '@' . $module;
        if (strpbrk($vendor, '@/:?#') !== false || strpbrk($module, '@/:?#') !== false) {
            throw new MalformedUrlException($id);
        }
        if ($vendor === '' or $module === '') {
            throw new IncompleteUrlException($id, 'vendor or module');
        }
        return self::create($id, $vendor, $module);
    }
    
    public static function createFromHttpAuthority(string $authority): FarahUrlAuthority {
        $parts = explode('@', $authority, 2);
        if (count($parts) < 2) {
            throw new IncompleteUrlException(FarahUrl::SCHEME_DEFAULT . '://' . $authority, 'vendor or module');
        }
        return self::createFromVendorAndModule($parts[0], $parts[1]);
    }
    
    private static function create(string $id, string $vendor, string $module): FarahUrlAuthority {
        static $cache = [];
        if (! isset($cache[$id])) {
            $cache[$id] = new FarahUrlAuthority($id, $vendor, $module);
        }
        return $cache[$id];
    }
    
    private string $id;
    
    private string $vendor;
    
    private string $module;
    
    private function __construct(string $id, string $vendor, string $module) {
        $this->id = $id;
        $this->vendor = $vendor;
        $this->module = $module;
    }
    
    public function __toString(): string {
        return $this->id;
    }
    
    public function getProtocol(): string {
        return FarahUrl::SCHEME_DEFAULT;
    }
    
    public function getVendor(): string {
        return $this->vendor;
    }
    
    public function getModule(): string {
        return $this->module;
    }
    
    public function equals($obj): bool {
        return ($obj instanceof self and ((string) $this === (string) $obj));
    }
    
    public function hash(): string {
        return (string) $this;
    }
}

