<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Internal;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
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
}