<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\FarahUrl;

use ArrayIterator;
use BackedEnum;
use Ds\Hashable;
use IteratorAggregate;
use Stringable;
use Traversable;
use UnexpectedValueException;

/**
 * Immutable value object for Farah URL query arguments.
 *
 * @implements IteratorAggregate<array-key, string|array<mixed>>
 *
 * @author Daniel Schulz
 * @since 2018-03-01
 */
final readonly class FarahUrlArguments implements IteratorAggregate, Hashable {
    
    public static function createEmpty(): FarahUrlArguments {
        return self::create('', []);
    }
    
    public static function createFromMany(FarahUrlArguments ...$argsList): FarahUrlArguments {
        $data = [];
        foreach ($argsList as $args) {
            $data += $args->getValueList();
        }
        return self::createFromParsedValues($data);
    }
    
    public static function createFromQuery(string $query): FarahUrlArguments {
        if ($query === '') {
            return self::createEmpty();
        }
        $valueList = [];
        parse_str($query, $valueList);
        return self::createFromParsedValues($valueList);
    }
    
    /**
     * @param array<mixed> $valueList
     */
    public static function createFromValueList(array $valueList): FarahUrlArguments {
        return self::createFromQuery(http_build_query(self::stringifyValues($valueList), '', '&', PHP_QUERY_RFC3986));
    }
    
    /**
     * @param array<mixed> $valueList
     * @return array<string|array<mixed>>
     */
    private static function stringifyValues(array $valueList): array {
        $strings = [];
        foreach ($valueList as $key => $value) {
            $strings[$key] = match (true) {
                is_array($value) => self::stringifyValues($value),
                $value === null => '',
                is_scalar($value) => (string) $value,
                $value instanceof Stringable => (string) $value,
                $value instanceof BackedEnum => (string) $value->value,
                default => throw new UnexpectedValueException("Cannot serialize query argument '$key' of type " . get_debug_type($value))
            };
        }
        
        return $strings;
    }
    
    /**
     * @param array<mixed> $valueList
     */
    private static function createFromParsedValues(array $valueList): FarahUrlArguments {
        $valueList = self::sortValues($valueList);
        return self::create(implode('&', [...self::serializeValues($valueList)]), $valueList);
    }
    
    /**
     * @param array<mixed> $valueList
     * @return array<string|array<mixed>>
     */
    private static function sortValues(array $valueList): array {
        uksort($valueList, static function (int|string $left, int|string $right): int {
            if (is_int($left) && is_int($right)) {
                return $left <=> $right;
            }
            if (is_string($left) && is_string($right)) {
                return strcmp($left, $right);
            }
            return is_int($left)
                ? -1
                : 1;
        });
        
        foreach ($valueList as $key => $value) {
            $valueList[$key] = is_array($value)
                ? self::sortValues($value)
                : (string) $value;
        }
        
        return $valueList;
    }
    
    /**
     * @param array<mixed> $valueList
     * @return iterable<string>
     */
    private static function serializeValues(array $valueList, string $parent = ''): iterable {
        $isList = $parent !== '' && array_is_list($valueList);
        foreach ($valueList as $key => $value) {
            // A nested array can emit several fields. Its index keeps those fields together.
            $name = $isList && ! is_array($value)
                ? ''
                : rawurlencode((string) $key);
            $name = $parent === ''
                ? $name
                : sprintf('%s[%s]', $parent, $name);
            if (is_array($value)) {
                yield from self::serializeValues($value, $name);
            } else {
                $value = rawurlencode((string) $value);
                yield $value === ''
                    ? $name
                    : "$name=$value";
            }
        }
    }
    
    /**
     * @param array<string|array<mixed>> $valueList
     */
    private static function create(string $id, array $valueList): FarahUrlArguments {
        return FarahUrlPool::find(self::class, $id) ?? FarahUrlPool::remember(new self($id, $valueList));
    }
    
    private string $id;
    
    /** @var array<string|array<mixed>> */
    private array $data;
    
    /**
     * @param array<string|array<mixed>> $data
     */
    private function __construct(string $id, array $data) {
        $this->id = $id;
        $this->data = $data;
    }
    
    public function __toString(): string {
        return $this->id;
    }
    
    public function get(string $key, mixed $default = null): mixed {
        return $this->data[$key] ?? $default;
    }
    
    public function has(string $key): bool {
        return isset($this->data[$key]);
    }
    
    /**
     * @return array<string|array<mixed>>
     */
    public function getValueList(): array {
        return $this->data;
    }
    
    /**
     * @return list<array-key>
     */
    public function getNameList(): array {
        return array_keys($this->data);
    }
    
    /**
     * @return Traversable<array-key, string|array<mixed>>
     */
    public function getIterator(): Traversable {
        return new ArrayIterator($this->data);
    }
    
    public function isEmpty(): bool {
        return $this->id === '';
    }
    
    public function withArgument(string $key, mixed $val): FarahUrlArguments {
        if (isset($this->data[$key]) and $this->data[$key] === $val) {
            return $this;
        } else {
            return self::createFromValueList([
                    $key => $val
                ] + $this->data);
        }
    }
    
    public function withoutArgument(string $key): FarahUrlArguments {
        if (isset($this->data[$key])) {
            $data = $this->data;
            unset($data[$key]);
            return self::createFromParsedValues($data);
        } else {
            return $this;
        }
    }
    
    public function withArguments(FarahUrlArguments $args): FarahUrlArguments {
        if ($this->isEmpty()) {
            return $args;
        }
        if ($args->isEmpty()) {
            return $this;
        }
        return self::createFromMany($args, $this);
    }
    
    public function equals($obj): bool {
        return ($obj instanceof self and ($this->id === $obj->id));
    }
    
    public function hash(): string {
        return $this->id;
    }
}
