<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Executable\ResultBuilderStrategy;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier;
use Slothsoft\Farah\Module\Executable\ExecutableInterface;
use Slothsoft\Farah\Module\Result\StreamBuilderStrategy\StreamBuilderStrategyInterface;

/**
 * MapResultBuilderTest
 *
 * @see MapResultBuilder
 *
 * @internal
 */
final class MapResultBuilderTest extends TestCase {
    
    #[Test]
    #[RunInSeparateProcess]
    public function testNamedStreamsAreFixedAtConstruction(): void {
        $context = $this->createStub(ExecutableInterface::class);
        $default = $this->createStub(StreamBuilderStrategyInterface::class);
        $named = $this->createStub(StreamBuilderStrategyInterface::class);
        $streams = ['0' => $named];
        $builder = new MapResultBuilder($default, $streams);
        $streams['0'] = $default;
        $type = FarahUrlStreamIdentifier::createFromString('0');
        $this->assertSame($type, $builder->normalizeStreamIdentifier($context, $type));
        $this->assertSame($named, $builder->buildResultStrategies($context, $type)->streamBuilder);
        $fallback = $builder->normalizeStreamIdentifier($context, FarahUrlStreamIdentifier::createXml());
        $this->assertSame(FarahUrlStreamIdentifier::createEmpty(), $fallback);
        $this->assertSame($default, $builder->buildResultStrategies($context, $fallback)->streamBuilder);
    }
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(MapResultBuilder::class), 'Failed to load class ' . MapResultBuilder::class . '.');
    }
}
