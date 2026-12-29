<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy;

use Slothsoft\Core\IO\FileInfoFactory;
use Slothsoft\Core\MimeTypeDictionary;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\Module\Asset\AssetArgumentsInterface;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Executable\ExecutableStrategies;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\Files\Base64FileResultBuilder;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\Files\HtmlFileResultBuilder;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\Files\TextFileResultBuilder;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\Files\XmlFileResultBuilder;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\ResultBuilderStrategyInterface;
use Slothsoft\Farah\Module\Manifest\ManifestVocabulary;
use SplFileInfo;

/**
 * Executable builder strategy for assets backed by files on disk.
 *
 * @author Daniel Schulz
 * @since 2018-05-27
 * @internal
 */
final readonly class FromFilesystemExecutableBuilder implements ExecutableBuilderStrategyInterface {
    
    public function buildExecutableStrategies(AssetInterface $context, FarahUrlArguments $args, AssetArgumentsInterface $typedArgs): ExecutableStrategies {
        $path = $context->getManifestElement()->getAttribute(ManifestVocabulary::ATTR_REALPATH);
        $type = $context->getManifestElement()->getAttribute(ManifestVocabulary::ATTR_TYPE, '*/*');
        
        $resultBuilder = $this->createResultBuilderForType($context->createUrl($args), FileInfoFactory::createFromPath($path), $type);
        
        return new ExecutableStrategies($resultBuilder);
    }
    
    private function createResultBuilderForType(FarahUrl $url, SplFileInfo $file, string $type): ResultBuilderStrategyInterface {
        if (MimeTypeDictionary::isXml($type)) {
            return new XmlFileResultBuilder($url, $file, $type);
        }
        if (MimeTypeDictionary::isHtml($type)) {
            return new HtmlFileResultBuilder($url, $file);
        }
        if (MimeTypeDictionary::isText($type)) {
            return new TextFileResultBuilder($url, $file);
        }
        return new Base64FileResultBuilder($url, $file);
    }
}

