<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlArguments;
use Slothsoft\Farah\Module\Executable\Executable;
use Slothsoft\Farah\Module\Executable\ResultBuilderStrategy\NullResultBuilder;
use Slothsoft\Farah\Module\Module;
use Slothsoft\FarahTesting\Constraints\FileEqualsTextFile;
use Slothsoft\FarahTesting\TestUtils;

/**
 * FontFaceBuilderTest
 *
 * @see FontFaceBuilder
 *
 * @internal
 */
final class FontFaceBuilderTest extends TestCase {
    
    /** @throws \Exception */
    public static function setUpBeforeClass(): void {
        TestUtils::changeWorkingDirectoryToComposerRoot();
        Module::registerWithXmlManifestAndDefaultAssets('slothsoft@test', 'test-files/test-fonts');
    }
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FontFaceBuilder::class), "Failed to load class 'Slothsoft\Farah\Internal\FontFaceBuilder'!");
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function test_generator(): void {
        $this->assertThat('farah://slothsoft@test/actual', new FileEqualsTextFile('farah://slothsoft@test/expected', FILE_IGNORE_NEW_LINES));
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function test_generatorReusesExecutableForEquivalentReferences(): void {
        $asset = Module::resolveToAsset(FarahUrl::createFromReference('farah://slothsoft@farah/font-face-generator'));
        $short = $asset->lookupExecutable(FarahUrlArguments::createFromValueList(['assets' => '//test/fonts']));
        $absolute = $asset->lookupExecutable(FarahUrlArguments::createFromValueList(['assets' => 'farah://slothsoft@test/fonts']));
        
        $this->assertSame($short, $absolute);
        $this->assertSame('farah://slothsoft@test/fonts', $short->getUrlArguments()->get('assets'));
        $this->assertSame('text/css', $short->lookupDefaultResult()->lookupMimeType());
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function test_generatorReadsTypedArguments(): void {
        $asset = Module::resolveToAsset(FarahUrl::createFromReference('farah://slothsoft@farah/font-face-generator'));
        $args = FarahUrlArguments::createFromQuery('assets=//test/missing');
        $typedArgs = new FontFaceArguments(FarahUrl::createFromReference('farah://slothsoft@test/fonts'));
        $strategies = (new FontFaceBuilder())->buildExecutableStrategies($asset, $args, $typedArgs);
        $result = (new Executable($asset, $args, $strategies))->lookupDefaultResult();
        
        $this->assertSame('text/css', $result->lookupMimeType());
        $this->assertSame(
            str_replace("\r\n", "\n", (string) file_get_contents('farah://slothsoft@test/expected')),
            str_replace("\r\n", "\n", $result->lookupStringWriter()->toString())
        );
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function test_generatorUsesNullTypedReference(): void {
        $asset = Module::resolveToAsset(FarahUrl::createFromReference('farah://slothsoft@farah/font-face-generator'));
        $args = FarahUrlArguments::createFromQuery('assets=//test/fonts');
        $strategies = (new FontFaceBuilder())->buildExecutableStrategies($asset, $args, new FontFaceArguments(null));
        
        $this->assertInstanceOf(NullResultBuilder::class, $strategies->resultBuilder);
    }
}
