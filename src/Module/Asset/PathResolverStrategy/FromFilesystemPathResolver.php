<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\PathResolverStrategy;

use Slothsoft\Core\FileSystem;
use Slothsoft\Core\MimeTypeDictionary;
use Slothsoft\Core\XML\LeanElement;
use Slothsoft\Farah\Exception\AssetPathNotFoundException;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Asset\ManifestElementBuilder;
use Slothsoft\Farah\Module\Manifest\ManifestVocabulary;
use SplFileInfo;

/**
 * Path resolver strategy that maps manifest asset paths to files on disk.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 * @internal
 */
final readonly class FromFilesystemPathResolver implements PathResolverStrategyInterface {
    
    /**
     * @return iterable<string>
     */
    public function loadChildren(AssetInterface $context): iterable {
        $element = $context->getManifestElement();
        $desiredMime = $element->getAttribute(ManifestVocabulary::ATTR_TYPE, '*/*');
        $desiredExtension = MimeTypeDictionary::guessExtension($desiredMime);
        $path = $element->getAttribute(ManifestVocabulary::ATTR_REALPATH);
        
        $files = FileSystem::scanDir($path, FileSystem::SCANDIR_FILEINFO);
        /** @var SplFileInfo $file */
        foreach ($files as $file) {
            $name = $file->getFilename();
            if ($file->isDir()) {
                yield $name;
            } else {
                $fileExtension = $file->getExtension();
                if ($desiredExtension === '') {
                    if (MimeTypeDictionary::matchesMime($fileExtension, $desiredMime)) {
                        yield $name;
                    }
                } else {
                    if ($fileExtension === $desiredExtension) {
                        yield substr($name, 0, -strlen($fileExtension) - 1);
                    }
                }
            }
        }
    }
    
    public function resolvePath(AssetInterface $context, string $name): LeanElement {
        $element = $context->getManifestElement();
        $type = $element->getAttribute(ManifestVocabulary::ATTR_TYPE, '*/*');
        $extension = MimeTypeDictionary::guessExtension($type);
        $directory = $element->getAttribute(ManifestVocabulary::ATTR_REALPATH);
        
        $path = $name;
        
        if (is_dir($directory . DIRECTORY_SEPARATOR . $path)) {
            $child = ManifestElementBuilder::createResourceDirectory($name, $path, $type);
        } else {
            if ($extension !== '') {
                $path .= '.' . $extension;
            }
            if (is_file($directory . DIRECTORY_SEPARATOR . $path)) {
                $child = ManifestElementBuilder::createResource($name, $path, $type);
            } else {
                throw new AssetPathNotFoundException($context, $name);
            }
        }
        
        $context->normalizeManifestElement($child);
        
        return $child;
    }
}

