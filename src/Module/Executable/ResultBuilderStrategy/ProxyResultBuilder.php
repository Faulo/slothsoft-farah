<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy;

use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Executable\Executable;
use Slothsoft\Farah\Module\Executable\ExecutableInterface;
use Slothsoft\Farah\Module\Result\ResultStrategies;

/**
 * Result builder strategy for proxy executable results.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 */
final readonly class ProxyResultBuilder implements ResultBuilderStrategyInterface {
    
    private ExecutableInterface $proxy;
    
    private FarahUrlStreamIdentifier $defaultType;
    
    public function __construct(ExecutableInterface $proxy, ?FarahUrlStreamIdentifier $defaultType = null) {
        $this->proxy = $proxy;
        $this->defaultType = $defaultType ?? Executable::resultIsDefault();
    }
    
    public function normalizeStreamIdentifier(ExecutableInterface $context, FarahUrlStreamIdentifier $requested): FarahUrlStreamIdentifier {
        if ($requested === Executable::resultIsDefault()) {
            return $requested;
        }
        $target = $this->proxy->normalizeStreamIdentifier($requested);
        if ($target === $this->proxy->normalizeStreamIdentifier($this->defaultType)) {
            return Executable::resultIsDefault();
        }
        
        // An empty local selector would reinstate the proxy's configured stream.
        return $target === Executable::resultIsDefault()
            ? $requested
            : $target;
    }
    
    public function buildResultStrategies(ExecutableInterface $context, FarahUrlStreamIdentifier $type): ResultStrategies {
        $target = $this->proxy->lookupResult($type === Executable::resultIsDefault()
            ? $this->defaultType
            : $type);
        return ResultStrategies::fromProxy($target);
    }
}

