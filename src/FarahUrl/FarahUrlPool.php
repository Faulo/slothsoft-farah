<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\FarahUrl;

use Stringable;

/**
 * Interns canonical URLs and their components for identity comparisons.
 *
 * @internal
 */
final class FarahUrlPool {
    /** @var array<class-string, array<string, Stringable>> */
    private static array $values = [];
    
    /**
     * @template T of Stringable
     * @param class-string<T> $type
     * @return T|null
     */
    public static function find(string $type, string $id): ?Stringable {
        $value = self::$values[$type][$id] ?? null;
        return $value instanceof $type
            ? $value
            : null;
    }
    
    /**
     * @template T of Stringable
     * @param T $value
     * @return T
     */
    public static function remember(Stringable $value): Stringable {
        self::$values[$value::class][(string) $value] = $value;
        return $value;
    }
}
