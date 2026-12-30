<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\API;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\IO\FileInfo;
use Slothsoft\FarahTesting\TestUtils;
use Symfony\Component\Process\Process;

/**
 * ScriptsTest
 *
 * @see \Slothsoft\Farah\Kernel
 * @see \Slothsoft\Farah\RequestStrategy\LookupAssetStrategy
 * @see \Slothsoft\Farah\ResponseStrategy\SendBodyStrategy
 *
 * @internal
 */
final class ScriptsTest extends TestCase {
    
    public function setUp(): void {
        TestUtils::changeWorkingDirectoryToComposerRoot();
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testComposerProjectTakesPrecedenceOverSiteForRelativeAssets(): void {
        $bootstrap = <<<'PHP'
            require 'vendor/autoload.php';
            Slothsoft\Farah\Module\Module::registerWithXmlManifestAndDefaultAssets('example@site', 'test-files/test-module');
            Slothsoft\Farah\Kernel::setCurrentSitemap('farah://example@site/sitemap');
            require 'scripts/farah-asset';
            PHP;
        foreach (['/example-domain' => 'assets/example-domain.xml', 'farah://example@site/data' => 'test-files/test-module/data.xml'] as $url => $file) {
            $process = new Process([PHP_BINARY, '-r', $bootstrap, '--', $url]);
            $process->mustRun();
            $this->assertSame('', $process->getErrorOutput());
            $this->assertStringEqualsFile($file, $process->getOutput());
        }
    }
    
    /**
     * @return array<array{0: string}>
     */
    public static function someFarahAssets(): array {
        return [
            'farah://slothsoft@farah/' => [
                'farah://slothsoft@farah/'
            ],
            'farah://slothsoft@farah/js/DOM' => [
                'farah://slothsoft@farah/js/DOM'
            ]
        ];
    }
    
    #[Test]
    #[RunInSeparateProcess]
    #[DataProvider('someFarahAssets')]
    public function testFarahAsset(string $url): void {
        $process = new Process([
            PHP_BINARY,
            'scripts/farah-asset',
            $url
        ]);
        
        $code = $process->run();
        $result = $process->getOutput();
        $errors = $process->getErrorOutput();
        
        $this->assertEquals('', $errors, 'Calling composer caused output to STDERR! Command:' . PHP_EOL . $process->getCommandLine());
        
        $this->assertEquals(0, $code, 'Calling composer returned non-zero code! Command:' . PHP_EOL . $process->getCommandLine());
        
        $this->assertEquals(FileInfo::readContents($url), $result, 'Calling composer produced wrong asset content! Command:' . PHP_EOL . $process->getCommandLine());
    }
}