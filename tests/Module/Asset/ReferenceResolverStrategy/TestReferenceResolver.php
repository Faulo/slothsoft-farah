<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ReferenceResolverStrategy;

use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Executable\Executable;
use Slothsoft\Farah\Module\Manifest\Manifest;

final class TestReferenceResolver implements ReferenceResolverStrategyInterface {
    
    public function resolveReference(AssetInterface $context, FarahUrlArguments $args, ?FarahUrlStreamIdentifier $type): ?FarahUrl {
        if ($context->getManifestElement()->hasAttribute(Manifest::ATTR_REFERENCE)) {
            return $type === Executable::resultIsXml()
                ? null
                : (new FromManifestReferenceResolver())->resolveReference($context, $args, $type);
        }
        if ($args->get('mode') === 'sitemap') {
            return FarahUrl::createFromReference('farah://slothsoft@farah/current-sitemap')
                ->withStreamIdentifier($type ?? FarahUrlStreamIdentifier::createEmpty());
        }
        return $type === FarahUrlStreamIdentifier::createFromString('preview')
            ? $context->getManifest()->createUrl('/fixed', $args)
            : null;
    }
}
