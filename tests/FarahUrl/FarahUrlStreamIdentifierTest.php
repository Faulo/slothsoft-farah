<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\FarahUrl;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;

/**
 * FarahUrlStreamIdentifierTest
 *
 * @see FarahUrlStreamIdentifier
 */
final class FarahUrlStreamIdentifierTest extends TestCase {
    
    #[RunInSeparateProcess]
    public function testEmptyFragmentReusesTheEmptyIdentifier(): void {
        $this->assertSame(FarahUrlStreamIdentifier::createEmpty(), FarahUrlStreamIdentifier::createFromString(''));
    }
    
    public function testIdentifierPreservesTheExactFragment(): void {
        $fragment = 'text%2Fxml';
        
        $this->assertSame($fragment, (string) FarahUrlStreamIdentifier::createFromString($fragment));
    }
}
