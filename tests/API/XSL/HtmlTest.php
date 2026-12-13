<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\API\XSL;

use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Constraint\IsEqual;
use Slothsoft\Farah\FarahUrl\FarahUrlAuthority;
use Slothsoft\FarahTesting\FarahServerTestCase;

/**
 * HtmlTest
 *
 * @see farah://slothsoft@farah/xsl/html
 *
 * @internal
 */
final class HtmlTest extends FarahServerTestCase {
    
    protected static function setUpServer(): void {
        self::$server->setModule(FarahUrlAuthority::createFromVendorAndModule('slothsoft', 'test-module'), 'test-files/test-module');
    }
    
    protected function setUpClient(): void {
        $this->client->request('GET', '/slothsoft@test-module/tests/html');
    }
    
    #[Test]
    public function test_titleIsUrl(): void {
        $actual = $this->client->executeScript(<<<EOT
return document.querySelector("title").textContent;
EOT
        );
        
        $this->assertThat($actual, new IsEqual('farah://slothsoft@test-module/tests/html'));
    }
}