<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\FarahUrl;

use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Slothsoft\Farah\Exception\IncompleteUrlException;
use Slothsoft\Farah\Exception\MalformedUrlException;

/**
 * FarahUrlAuthorityTest
 *
 * @see FarahUrlAuthority
 *
 * @internal
 */
final class FarahUrlAuthorityTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(FarahUrlAuthority::class), "Failed to load class 'Slothsoft\Farah\FarahUrl\FarahUrlAuthority'!");
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testBothFactoriesReuseTheSameAuthority(): void {
        $this->assertSame(
            FarahUrlAuthority::createFromVendorAndModule('vendor', 'module'),
            FarahUrlAuthority::createFromHttpAuthority('vendor@module')
        );
    }
    
    #[Test]
    #[TestWith(['a@b', 'c'])]
    #[TestWith(['a', 'b@c'])]
    #[TestWith(['a/b', 'c'])]
    #[TestWith(['a', 'b/c'])]
    #[TestWith(['vendor:password', 'module'])]
    #[TestWith(['vendor', 'module:80'])]
    #[TestWith(['vendor?flag', 'module'])]
    #[TestWith(['vendor#flag', 'module'])]
    #[TestWith(['vendor', 'module?flag'])]
    #[TestWith(['vendor', 'module#flag'])]
    public function testAuthorityPartsRejectInvalidDelimiters(string $vendor, string $module): void {
        $this->expectException(MalformedUrlException::class);
        FarahUrlAuthority::createFromVendorAndModule($vendor, $module);
    }
    
    #[Test]
    #[TestWith(['a@b@c'])]
    #[TestWith(['a/b@c'])]
    #[TestWith(['a@b/c'])]
    #[TestWith(['vendor:password@module'])]
    #[TestWith(['vendor@module:80'])]
    #[TestWith(['vendor@module?flag'])]
    #[TestWith(['vendor@module#flag'])]
    public function testHttpAuthorityRejectsInvalidDelimiters(string $authority): void {
        $this->expectException(MalformedUrlException::class);
        FarahUrlAuthority::createFromHttpAuthority($authority);
    }
    
    #[Test]
    #[TestWith(['vendor'])]
    #[TestWith(['vendor@'])]
    #[TestWith(['@module'])]
    public function testHttpAuthorityRequiresBothParts(string $authority): void {
        $this->expectException(IncompleteUrlException::class);
        FarahUrlAuthority::createFromHttpAuthority($authority);
    }
}
