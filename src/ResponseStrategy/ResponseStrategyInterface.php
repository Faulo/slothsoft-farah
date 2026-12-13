<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\ResponseStrategy;

use Psr\Http\Message\ResponseInterface;

/**
 * Sends an HTTP response to the client.
 */
interface ResponseStrategyInterface {
    
    /**
     * Send the response components handled by this strategy.
     */
    public function process(ResponseInterface $response): void;
}

