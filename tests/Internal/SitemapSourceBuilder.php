<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use Slothsoft\Core\IO\Writable\DOMWriterInterface;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Asset\AssetArgumentsInterface;
use Slothsoft\Farah\Module\Asset\AssetInterface;
use Slothsoft\Farah\Module\Asset\ExecutableBuilderStrategy\ExecutableBuilderStrategyInterface;
use Slothsoft\Farah\Module\Executable\ExecutableStrategies;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\MapResultBuilder;
use Slothsoft\Farah\Module\Module;
use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\DOMWriterStreamBuilder;

/**
 * Supplies source documents through real module lookup for sitemap tests.
 *
 * @internal
 */
final class SitemapSourceBuilder implements ExecutableBuilderStrategyInterface {
    private static DOMWriterInterface $writer;
    
    private static ?DOMWriterInterface $alternateWriter = null;
    
    public static ?FarahUrlArguments $lastArguments = null;
    
    public static function register(DOMWriterInterface $writer, ?DOMWriterInterface $alternateWriter = null): FarahUrl {
        self::$writer = $writer;
        self::$alternateWriter = $alternateWriter;
        self::$lastArguments = null;
        Module::registerWithXmlManifestAndDefaultAssets('test@sitemap-source', 'test-files/sitemap-source', false);
        return FarahUrl::createFromReference('farah://test@sitemap-source/source');
    }
    
    public function buildExecutableStrategies(AssetInterface $context, FarahUrlArguments $args, AssetArgumentsInterface $typedArgs): ExecutableStrategies {
        self::$lastArguments = $args;
        $builder = new MapResultBuilder(new DOMWriterStreamBuilder(self::$writer));
        if (self::$alternateWriter !== null) {
            $builder->addStreamBuilder(FarahUrlStreamIdentifier::createFromString('configuration'), new DOMWriterStreamBuilder(self::$alternateWriter));
        }
        return new ExecutableStrategies($builder);
    }
}
