<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy;

use Slothsoft\Farah\Dictionary;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Asset\LinkInstructionCollection;
use Slothsoft\Farah\Module\Asset\UseInstructionCollection;
use Slothsoft\Farah\Module\DOMWriter\AssetDocumentDOMWriter;
use Slothsoft\Farah\Module\Manifest\ManifestVocabulary;

/**
 * Instruction builder that creates link and use collections from manifest metadata.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 */
final readonly class FromManifestInstructionBuilder implements InstructionBuilderStrategyInterface {
    
    public function buildUseInstructions(AssetInterface $context, FarahUrlArguments $args): UseInstructionCollection {
        $writers = [];
        $template = null;
        /** @var AssetInterface $asset */
        foreach ($context->getAssetChildren() as $asset) {
            $name = $asset->getManifestElement()->getAttribute(ManifestVocabulary::ATTR_NAME);
            switch ($args->get(ManifestVocabulary::PARAM_LOAD, '')) {
                case ManifestVocabulary::PARAM_LOAD_TREE:
                    if ($asset->isUseManifestInstruction() or $asset->isUseDocumentInstruction() or $asset->isUseTemplateInstruction()) {
                        $writers[] = new AssetDocumentDOMWriter($asset->createRealUrl($args), $name, $asset->isUseDocumentInstruction());
                    }
                    break;
                case ManifestVocabulary::PARAM_LOAD_CHILDREN:
                    if ($asset->isUseManifestInstruction() or $asset->isUseDocumentInstruction() or $asset->isUseTemplateInstruction()) {
                        $writers[] = new AssetDocumentDOMWriter($asset->createRealUrl($args->withoutArgument(ManifestVocabulary::PARAM_LOAD)), $name, $asset->isUseDocumentInstruction());
                    }
                    break;
                default:
                    if ($asset->isUseManifestInstruction()) {
                        $writers[] = UseInstructionCollection::createManifestWriter($asset->createRealUrl($args), $name);
                    }
                    if ($asset->isUseDocumentInstruction()) {
                        $writers[] = new AssetDocumentDOMWriter($asset->createRealUrl($args), $name, true);
                    }
                    if ($asset->isUseTemplateInstruction()) {
                        $template = $asset->createRealUrl($args);
                    }
                    break;
            }
        }
        return new UseInstructionCollection($context->createUrl($args), $writers, $template);
    }
    
    public function buildLinkInstructions(AssetInterface $context, FarahUrlArguments $args): LinkInstructionCollection {
        $stylesheetUrls = [];
        $scriptUrls = [];
        $moduleUrls = [];
        $contentUrls = [];
        $dictionaryUrls = [];
        /** @var AssetInterface $asset */
        foreach ($context->getAssetChildren() as $asset) {
            if ($asset->isUseDocumentInstruction()) {
                $executable = $asset->lookupExecutable($args);
                $links = $executable->lookupLinkInstructions();
                array_push($stylesheetUrls, ...$links->stylesheetUrls);
                array_push($scriptUrls, ...$links->scriptUrls);
                array_push($moduleUrls, ...$links->moduleUrls);
                array_push($contentUrls, ...$links->contentUrls);
                array_push($dictionaryUrls, ...$links->dictionaryUrls);
            }
            if ($asset->isLinkStylesheetInstruction()) {
                $stylesheetUrls[] = $asset->lookupExecutable($args)->createRealUrl();
            }
            if ($asset->isLinkScriptInstruction()) {
                $scriptUrls[] = $asset->lookupExecutable($args)->createRealUrl();
            }
            if ($asset->isLinkModuleInstruction()) {
                $moduleUrls[] = $asset->lookupExecutable($args)->createRealUrl();
            }
            if ($asset->isLinkContentInstruction()) {
                $contentUrls[] = $asset->lookupExecutable($args)->createRealUrl();
            }
            if ($asset->isLinkDictionaryInstruction()) {
                $url = $asset->lookupExecutable($args)->createRealUrl();
                $dictionaryUrls[] = $url;
                Dictionary::getInstance()->registerDictionary($url);
            }
        }
        return new LinkInstructionCollection($stylesheetUrls, $scriptUrls, $moduleUrls, $contentUrls, $dictionaryUrls);
    }
}
