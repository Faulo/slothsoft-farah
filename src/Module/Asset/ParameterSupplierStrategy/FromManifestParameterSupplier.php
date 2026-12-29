<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ParameterSupplierStrategy;

use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Manifest\ManifestVocabulary;

/**
 * Parameter supplier strategy that reads parameters from manifest metadata.
 *
 * @author Daniel Schulz
 * @since 2018-05-29
 * @internal
 */
final readonly class FromManifestParameterSupplier implements ParameterSupplierStrategyInterface {
    
    public function supplyParameters(AssetInterface $context): iterable {
        $element = $context->getManifestElement();
        yield $element->getAttribute(ManifestVocabulary::ATTR_PARAM_KEY) => $element->getAttribute(ManifestVocabulary::ATTR_PARAM_VAL);
    }
}

