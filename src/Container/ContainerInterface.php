<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Container;

/**
 * Stores objects under caller-supplied identifiers.
 */
interface ContainerInterface {
    
    /**
     * Store or replace the object associated with an identifier.
     */
    public function put(mixed $id, object $entry): void;
    
    /**
     * Retrieve the object associated with an identifier.
     */
    public function get(mixed $id): object;
    
    /**
     * Report whether an identifier has a stored object.
     */
    public function has(mixed $id): bool;
}

