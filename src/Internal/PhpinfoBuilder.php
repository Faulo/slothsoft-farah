<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use DOMDocument;
use Generator;
use Masterminds\HTML5;
use Slothsoft\Core\IO\Writable\Delegates\ChunkWriterFromChunksDelegate;
use Slothsoft\Core\IO\Writable\Delegates\DOMWriterFromDocumentDelegate;
use Slothsoft\Farah\Exception\MalformedDocumentException;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\Module\Asset\AssetArgumentsInterface;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy\ExecutableBuilderStrategyInterface;
use Slothsoft\Farah\Module\Executable\ExecutableStrategies;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\ChunkWriterResultBuilder;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\DOMWriterResultBuilder;

/**
 * Executable builder for exposing PHP runtime information through a Farah asset.
 *
 * @author Daniel Schulz
 * @since 2018-07-02
 * @internal
 */
final readonly class PhpinfoBuilder implements ExecutableBuilderStrategyInterface {
    
    private static function getContent(): string {
        ob_start();
        phpinfo();
        $data = ob_get_contents();
        ob_end_clean();
        return $data;
    }
    
    public function buildExecutableStrategies(AssetInterface $context, FarahUrlArguments $args, AssetArgumentsInterface $typedArgs): ExecutableStrategies {
        $resultBuilder = match (PHP_SAPI) {
            'cli' => new ChunkWriterResultBuilder(
                new ChunkWriterFromChunksDelegate(function (): Generator {
                    yield '<pre>\n';
                    yield htmlentities(self::getContent(), ENT_XML1 | ENT_DISALLOWED, 'UTF-8');
                    yield '</pre>';
                }), 'phpinfo.xhtml'),
            default => new DOMWriterResultBuilder(self::createDocumentWriter($context->createRealUrl($args)), 'phpinfo'),
        };
        
        return new ExecutableStrategies($resultBuilder);
    }
    
    private static function createDocumentWriter(FarahUrl $url): DOMWriterFromDocumentDelegate {
        return new DOMWriterFromDocumentDelegate(static function () use ($url): DOMDocument {
            $document = (new HTML5())->loadHTML(self::getContent());
            $document->documentURI = (string) $url;
            $root = $document->documentElement ?? throw new MalformedDocumentException('phpinfo');
            foreach (iterator_to_array($root->attributes, false) as $attr) {
                $root->removeAttributeNode($attr);
            }
            return $document;
        });
    }
    
}

