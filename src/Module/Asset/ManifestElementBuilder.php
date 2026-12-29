<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset;

use Slothsoft\Core\XML\LeanElement;
use Slothsoft\Farah\Module\Manifest\ManifestVocabulary;

/**
 * Builder for normalized manifest element metadata used by asset resolution.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 *
 * @internal
 */
final class ManifestElementBuilder {
    
    public static function createResource(string $name, string $path, string $type): LeanElement {
        return LeanElement::createOneFromArray(ManifestVocabulary::TAG_RESOURCE, [
            ManifestVocabulary::ATTR_NAME => $name,
            ManifestVocabulary::ATTR_PATH => $path,
            ManifestVocabulary::ATTR_TYPE => $type
        ]);
    }
    
    public static function createResourceDirectory(string $name, string $path, string $type): LeanElement {
        return LeanElement::createOneFromArray(ManifestVocabulary::TAG_RESOURCE_DIRECTORY, [
            ManifestVocabulary::ATTR_NAME => $name,
            ManifestVocabulary::ATTR_PATH => $path,
            ManifestVocabulary::ATTR_TYPE => $type
        ]);
    }
}

