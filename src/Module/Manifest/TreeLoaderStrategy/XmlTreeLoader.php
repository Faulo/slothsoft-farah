<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Manifest\TreeLoaderStrategy;

use Slothsoft\Core\DOMHelper;
use Slothsoft\Core\IO\FileInfo;
use Slothsoft\Core\XML\LeanElement;
use Slothsoft\Farah\Exception\FileNotFoundException;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\Module\Manifest\Manifest;
use Slothsoft\Farah\Module\Manifest\ManifestInterface;
use Throwable;

/**
 * Tree loader strategy for XML manifest trees.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 */
final readonly class XmlTreeLoader implements TreeLoaderStrategyInterface {
    public function loadTree(ManifestInterface $context): LeanElement {
        $xmlFile = $context->createManifestFile('manifest.xml');
        
        if (! $xmlFile->isFile()) {
            throw new FileNotFoundException($xmlFile);
        }
        $xmlMTime = $xmlFile->getMTime();
        
        $tmpFile = $context->createCacheFile('manifest.tmp', null, FarahUrlArguments::createFromValueList([
            'loader' => hash_file('sha256', __FILE__),
            'format' => Manifest::CACHE_VERSION,
            'path' => $xmlFile->getRealPath()
        ]));
        
        if ($tmpFile->isFile()) {
            if ($tmpFile->getMTime() === $xmlMTime) {
                try {
                    $contents = FileInfo::readContents($tmpFile);
                    $element = @unserialize($contents, [
                        'allowed_classes' => [
                            LeanElement::class
                        ]
                    ]);
                    if ($element instanceof LeanElement && $element->getTag()) {
                        return $element;
                    }
                } catch (Throwable) {
                }
            }
        }
        
        $dom = new DOMHelper();
        $element = LeanElement::createTreeFromDOMDocument($dom->loadDocument($xmlFile->getRealPath()));
        
        $context->normalizeManifestTree($element);
        file_put_contents((string) $tmpFile, serialize($element));
        touch((string) $tmpFile, $xmlMTime);
        
        return $element;
    }
}
