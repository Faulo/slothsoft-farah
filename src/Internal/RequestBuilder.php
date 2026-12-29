<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use DOMDocument;
use Slothsoft\Core\Configuration\ConfigurationRequiredException;
use Slothsoft\Core\DOMHelper;
use Slothsoft\Core\IO\Writable\Delegates\DOMWriterFromDocumentDelegate;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\Kernel;
use Slothsoft\Farah\Module\Asset\AssetArgumentsInterface;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy\ExecutableBuilderStrategyInterface;
use Slothsoft\Farah\Module\Executable\ExecutableStrategies;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\DOMWriterResultBuilder;
use Slothsoft\Farah\Module\Manifest\Manifest;
use Slothsoft\Farah\Module\Manifest\ManifestVocabulary;

/**
 * Executable builder for exposing the current Farah request as XML.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 * @internal
 */
final readonly class RequestBuilder implements ExecutableBuilderStrategyInterface {
    
    public function buildExecutableStrategies(AssetInterface $context, FarahUrlArguments $args, AssetArgumentsInterface $typedArgs): ExecutableStrategies {
        $url = $context->createRealUrl($args);
        $writer = new DOMWriterFromDocumentDelegate(static function () use ($args, $url): DOMDocument {
            $targetDoc = new DOMDocument();
            $targetDoc->documentURI = (string) $url;
            $rootNode = $targetDoc->createElementNS(DOMHelper::NS_FARAH_MODULE, Manifest::TAG_REQUEST_INFO);
            $rootNode->setAttribute(ManifestVocabulary::ATTR_SCHEMAVERSION, '1.1');
            try {
                $request = Kernel::getCurrentRequest();
                $rootNode->setAttribute(ManifestVocabulary::ATTR_HREF, (string) $request->getUri());
            } catch (ConfigurationRequiredException) {
            }
            
            try {
                $pageUrl = Kernel::getCurrentPage();
                $rootNode->setAttribute(ManifestVocabulary::ATTR_URL, (string) $pageUrl);
            } catch (ConfigurationRequiredException) {
            }
            
            foreach ($args as $name => $value) {
                if (is_string($value)) {
                    $childNode = $targetDoc->createElementNS(DOMHelper::NS_FARAH_MODULE, 'param');
                    $childNode->setAttribute(ManifestVocabulary::ATTR_PARAM_KEY, $name);
                    $childNode->setAttribute(ManifestVocabulary::ATTR_PARAM_VAL, $value);
                    $rootNode->appendChild($childNode);
                }
            }
            
            $targetDoc->appendChild($rootNode);
            return $targetDoc;
        });
        $resultBuilder = new DOMWriterResultBuilder($writer, 'request');
        return new ExecutableStrategies($resultBuilder);
    }
}

