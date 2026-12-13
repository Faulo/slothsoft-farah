<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\RequestStrategy;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Builds an HTTP response from a server request.
 */
interface RequestStrategyInterface {
    
    /**
     * Resolve the request and return the response to send.
     */
    public function process(ServerRequestInterface $request): ResponseInterface;
}

