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
    public function testFactoriesReuseThePooledIdentifiers(): void {
        $this->assertSame(FarahUrlStreamIdentifier::createEmpty(), FarahUrlStreamIdentifier::createFromString(''));
        $this->assertSame(FarahUrlStreamIdentifier::createXml(), FarahUrlStreamIdentifier::createFromString('xml'));
        $this->assertSame(FarahUrlStreamIdentifier::createHtml(), FarahUrlStreamIdentifier::createFromString('html'));
    }
    
    #[Test]
    public function testIdentifierPreservesTheExactFragment(): void {
        $fragment = 'text%2Fxml';
        
        $this->assertSame($fragment, (string) FarahUrlStreamIdentifier::createFromString($fragment));
    }
}
