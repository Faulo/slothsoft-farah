<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\API;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Constraint\IsEqual;
use PHPUnit\Framework\TestCase;
use Slothsoft\Core\IO\FileInfo;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\Module;

/**
 * StreamTest
 *
 * @see Module
 * @see \Slothsoft\Farah\Module\Result\Result
 *
 * @internal
 */
final class StreamTest extends TestCase {
    
    /**
     * @return iterable<array{0: string, 1: string}>
     */
    public static function someFarahAssets(): iterable {
        yield 'farah://slothsoft@farah/' => [
            'farah://slothsoft@farah/',
            'dynamic'
        ];
        yield 'farah://slothsoft@farah/js/DOMHelper' => [
            'farah://slothsoft@farah/js/DOM',
            'file'
        ];
        yield 'farah://slothsoft@farah/example-page' => [
            'farah://slothsoft@farah/example-page',
            'xslt'
        ];
    }
    
    #[Test]
    #[RunInSeparateProcess]
    #[DataProvider('someFarahAssets')]
    public function test_FarahAssetStream_getContents(string $ref, string $type): void {
        $url = FarahUrl::createFromReference($ref);
        
        $stream = Module::resolveToStreamWriter($url)->toStream();
        
        $this->assertThat((string) $stream, new IsEqual($this->getExpectedContent($ref, $type)));
        $this->assertThat((string) $stream, new IsEqual($this->getExpectedContent($ref, $type)));
    }
    
    private function getExpectedContent(string $ref, string $type): string {
        $contents = FileInfo::readContents($ref);
        return $contents;
    }
    
    #[Test]
    #[RunInSeparateProcess]
    #[DataProvider('someFarahAssets')]
    public function test_FarahAssetStream_getSize(string $ref, string $type): void {
        $url = FarahUrl::createFromReference($ref);
        
        $stream = Module::resolveToStreamWriter($url)->toStream();
        
        $this->assertThat($stream->getSize(), new IsEqual($this->getExpectedSize($ref, $type)));
        $this->assertThat($stream->getSize(), new IsEqual($this->getExpectedSize($ref, $type)));
    }
    
    private function getExpectedSize(string $ref, string $type): int {
        return strlen($this->getExpectedContent($ref, $type));
    }
    
    #[Test]
    #[RunInSeparateProcess]
    #[DataProvider('someFarahAssets')]
    public function test_FarahAssetStream_isSeekable(string $ref, string $type): void {
        $url = FarahUrl::createFromReference($ref);
        
        $stream = Module::resolveToStreamWriter($url)->toStream();
        
        $this->assertThat($stream->isSeekable(), new IsEqual($this->getExpectedSeekable($ref, $type)));
        $this->assertThat($stream->isSeekable(), new IsEqual($this->getExpectedSeekable($ref, $type)));
    }
    
    private function getExpectedSeekable(string $ref, string $type): bool {
        return true;
    }
}
