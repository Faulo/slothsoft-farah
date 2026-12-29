<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\InstructionStrategy;

use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Manifest\ManifestVocabulary;

/**
 * Instruction strategy that reads instruction behavior from manifest element metadata.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 * @internal
 */
final readonly class FromManifestInstruction implements InstructionStrategyInterface {
    
    public function isImportSelf(AssetInterface $context): bool {
        return $context->getManifestElement()->getAttribute(ManifestVocabulary::ATTR_IMPORT, '') === ManifestVocabulary::ATTR_IMPORT_SELF;
    }
    
    public function isImportChildren(AssetInterface $context): bool {
        return $context->getManifestElement()->getAttribute(ManifestVocabulary::ATTR_IMPORT, '') === ManifestVocabulary::ATTR_IMPORT_CHILDREN;
    }
    
    public function isUseManifest(AssetInterface $context): bool {
        return $context->getManifestElement()->getAttribute(ManifestVocabulary::ATTR_USE, '') === ManifestVocabulary::ATTR_USE_MANIFEST;
    }
    
    public function isUseDocument(AssetInterface $context): bool {
        return $context->getManifestElement()->getAttribute(ManifestVocabulary::ATTR_USE, '') === ManifestVocabulary::ATTR_USE_DOCUMENT;
    }
    
    public function isUseTemplate(AssetInterface $context): bool {
        return $context->getManifestElement()->getAttribute(ManifestVocabulary::ATTR_USE, '') === ManifestVocabulary::ATTR_USE_TEMPLATE;
    }
    
    public function isLinkStylesheet(AssetInterface $context): bool {
        return $context->getManifestElement()->getAttribute(ManifestVocabulary::ATTR_USE, '') === ManifestVocabulary::ATTR_USE_STYLESHEET;
    }
    
    public function isLinkScript(AssetInterface $context): bool {
        return $context->getManifestElement()->getAttribute(ManifestVocabulary::ATTR_USE, '') === ManifestVocabulary::ATTR_USE_SCRIPT;
    }
    
    public function isLinkModule(AssetInterface $context): bool {
        return $context->getManifestElement()->getAttribute(ManifestVocabulary::ATTR_USE, '') === ManifestVocabulary::ATTR_USE_MODULE;
    }
    
    public function isLinkContent(AssetInterface $context): bool {
        return $context->getManifestElement()->getAttribute(ManifestVocabulary::ATTR_USE, '') === ManifestVocabulary::ATTR_USE_CONTENT;
    }
    
    public function isLinkDictionary(AssetInterface $context): bool {
        return $context->getManifestElement()->getAttribute(ManifestVocabulary::ATTR_USE, '') === ManifestVocabulary::ATTR_USE_DICTIONARY;
    }
    
    public function isParameterSupplier(AssetInterface $context): bool {
        return false;
    }
}

