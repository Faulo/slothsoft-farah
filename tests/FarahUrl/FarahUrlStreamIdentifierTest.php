<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\FarahUrl;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * FarahUrlStreamIdentifierTest
 *
 * @see FarahUrlStreamIdentifier
 *
 * @internal
 */
final class FarahUrlStreamIdentifierTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FarahUrlStreamIdentifier::class), "Failed to load class 'Slothsoft\Farah\FarahUrl\FarahUrlStreamIdentifier'!");
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testEmptyFragmentReusesTheEmptyIdentifier(): void {
        $this->assertSame(FarahUrlStreamIdentifier::createEmpty(), FarahUrlStreamIdentifier::createFromString(''));
    }
    
    #[Test]
    public function testIdentifierPreservesTheExactFragment(): void {
        $fragment = 'text%2Fxml';
        
        $this->assertSame($fragment, (string) FarahUrlStreamIdentifier::createFromString($fragment));
    }
}
