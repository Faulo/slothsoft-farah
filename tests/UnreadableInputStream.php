<?php
declare(strict_types = 1);

namespace Slothsoft\Farah;

final class UnreadableInputStream {
    
    /** @var resource|null */
    public $context;
    
    public function url_stat(string $path, int $flags): false {
        return false;
    }
    
    public function stream_open(string $path, string $mode, int $options, ?string &$openedPath): false {
        return false;
    }
}
