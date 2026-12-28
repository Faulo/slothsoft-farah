<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ReferenceResolverStrategy;

use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Executable\Executable;

/**
 * Exposes the XML representation of the active transformation template.
 */
final class TransformationReferenceResolver implements ReferenceResolverStrategyInterface {
    
    public function resolveReference(AssetInterface $context, FarahUrlArguments $args, ?FarahUrlStreamIdentifier $type): ?FarahUrl {
        if ($type !== FarahUrlStreamIdentifier::createFromString('xsl-template')) {
            return null;
        }
        $instructions = $context->lookupExecutable($args)->lookupUseInstructions();
        return $instructions->templateUrl?->withStreamIdentifier(Executable::resultIsXml());
    }
}
