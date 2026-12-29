<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\PathResolverStrategy;

use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Manifest\ManifestVocabulary;

/** @internal */
trait LoadChildrenFromManifestTrait {
    
    /**
     * @return iterable<string>
     */
    public function loadChildren(AssetInterface $context): iterable {
        foreach ($context->getManifestElement()->getChildren() as $element) {
            yield $element->getAttribute(ManifestVocabulary::ATTR_NAME);
        }
    }
}

