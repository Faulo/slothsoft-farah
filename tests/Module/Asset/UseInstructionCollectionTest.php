<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Farah\FarahUrl\FarahUrl;
use Slothsoft\Farah\Module\DOMWriter\AssetFragmentDOMWriter;

/**
 * UseInstructionCollectionTest
 *
 * @see UseInstructionCollection
 *
 * @internal
 */
final class UseInstructionCollectionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(UseInstructionCollection::class), 'Failed to load class ' . UseInstructionCollection::class . '.');
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testFragmentUsesOrderedWriterSnapshot(): void {
        $root = FarahUrl::createFromReference('farah://test@use/page');
        $first = UseInstructionCollection::createManifestWriter($root, 'first');
        $second = UseInstructionCollection::createManifestWriter($root, 'second');
        $instructions = new UseInstructionCollection($root, [$first, $second, $first], $root->withPath('/template'));
        $this->assertSame([$first, $second], $instructions->dataWriters);
        $writer = new AssetFragmentDOMWriter($instructions->rootUrl, $instructions->dataWriters);
        $nodes = $writer->toDocument()->getElementsByTagNameNS('*', 'manifest-info');
        $this->assertSame(2, $nodes->length);
        $this->assertSame('first', $nodes->item(0)?->getAttribute('name'));
        $this->assertSame('second', $nodes->item(1)?->getAttribute('name'));
    }
}
