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