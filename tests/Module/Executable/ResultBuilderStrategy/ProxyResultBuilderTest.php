<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Executable\Executable;
use Slothsoft\Farah\Module\Executable\ExecutableInterface;
use Slothsoft\Farah\Module\Result\ResultInterface;

/**
 * ProxyResultBuilderTest
 *
 * @see ProxyResultBuilder
 *
 * @internal
 */
final class ProxyResultBuilderTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(ProxyResultBuilder::class), 'Failed to load class ' . ProxyResultBuilder::class . '.');
    }
    
    #[Test]
    public function testPooledDefaultStreamUsesTheReferencedStream(): void {
        $default = FarahUrlStreamIdentifier::createFromString('json');
        $requested = FarahUrlStreamIdentifier::createEmpty();
        $this->assertSame(Executable::resultIsDefault(), $requested);
        $result = $this->createMock(ResultInterface::class);
        $realUrl = FarahUrl::createFromReference('farah://slothsoft@farah/current-sitemap#json');
        $result->method('createRealUrl')->willReturn($realUrl);
        $result->method('lookupMimeType')->willReturn('application/json');
        $proxy = $this->createMock(ExecutableInterface::class);
        $proxy->expects($this->once())->method('lookupResult')->with($this->identicalTo($default))->willReturn($result);
        
        $strategies = (new ProxyResultBuilder($proxy, $default))->buildResultStrategies($this->createMock(ExecutableInterface::class), $requested);
        
        $this->assertSame('application/json', $strategies->streamBuilder->buildStreamMimeType($result));
    }
}
