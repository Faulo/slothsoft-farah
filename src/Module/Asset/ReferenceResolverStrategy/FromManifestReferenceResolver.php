<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ReferenceResolverStrategy;

use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Manifest\ManifestVocabulary;

/**
 * Follows the manifest ref, giving its query arguments precedence.
 */
final readonly class FromManifestReferenceResolver implements ReferenceResolverStrategyInterface {
    
    public function resolveReference(AssetInterface $context, FarahUrlArguments $args, ?FarahUrlStreamIdentifier $type): ?FarahUrl {
        $element = $context->getManifestElement();
        if (! $element->hasAttribute(ManifestVocabulary::ATTR_REFERENCE)) {
            return null;
        }
        $url = FarahUrl::createFromReference($element->getAttribute(ManifestVocabulary::ATTR_REFERENCE))
            ->withAdditionalQueryArguments($args, false);
        return $type === null
            ? $url
            : $url->withStreamIdentifier($type);
    }
}
