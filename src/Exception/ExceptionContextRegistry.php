<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Exception;

use Closure;
use Throwable;
use WeakMap;

/** @internal */
final class ExceptionContextRegistry {
    /** @var WeakMap<Throwable, ExceptionContext>|null */
    private static ?WeakMap $contexts = null;
    
    /** @param Closure(): ExceptionContext $create */
    public static function get(Throwable $exception, Closure $create): ExceptionContext {
        self::$contexts ??= new WeakMap();
        return self::$contexts[$exception] ??= $create();
    }
}
