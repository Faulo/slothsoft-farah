<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Module\Asset;

use Ds\Set;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Slothsoft\Farah\FarahUrl\FarahUrl;

/**
 * LinkInstructionCollectionTest
 *
 * @see LinkInstructionCollection
 *
 * @internal
 */
final class LinkInstructionCollectionTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(LinkInstructionCollection::class), 'Failed to load class ' . LinkInstructionCollection::class . '.');
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testMergePreservesBothInputsAndFirstOccurrenceOrder(): void {
        $a = FarahUrl::createFromReference('farah://test@links/a');
        $b = $a->withPath('/b');
        $urls = new Set([$a]);
        $left = new LinkInstructionCollection(stylesheetUrls: $urls, scriptUrls: [$b]);
        $urls->clear();
        $right = new LinkInstructionCollection(stylesheetUrls: [$b, $a], scriptUrls: [$a]);
        $combined = $left->mergeWith($right);
        $this->assertSame([$a], $left->stylesheetUrls);
        $this->assertSame([$b, $a], $right->stylesheetUrls);
        $this->assertSame([$a, $b], $combined->stylesheetUrls);
        $this->assertSame([$b, $a], $combined->scriptUrls);
        $this->assertSame([$a, $b], $left->withStylesheets($b, $a)->stylesheetUrls);
    }
}
