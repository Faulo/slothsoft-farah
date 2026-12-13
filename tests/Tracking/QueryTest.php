<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Tracking;

use ArrayIterator;
use PHPUnit\Framework\Attributes\Test;
use mysqli;
use mysqli_result;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;
use RuntimeException;
use Slothsoft\Core\DBMS\Client;
use Slothsoft\Core\DBMS\Manager;

/**
 * QueryTest
 *
 * @see Query
 *
 * @internal
 */
final class QueryTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(Query::class), 'Failed to load class ' . Query::class . '.');
    }
    
    /** @var list<mysqli_result|false> */
    private array $queryResults = [];
    
    protected function setUp(): void {
        if (! extension_loaded('mysqli')) {
            $this->markTestSkipped('Tracking database tests require mysqli.');
        }
    }
    
    protected function tearDown(): void {
        $this->assertSame([], $this->queryResults, 'Expected tracking queries did not run.');
    }
    
    /** @return iterable<string, array{string}> */
    public static function readOperations(): iterable {
        foreach (['select', 'group', 'count', 'rollback', 'current', 'outdated', 'parse', 'backup', 'import'] as $operation) {
            yield $operation => [$operation];
        }
    }
    
    #[Test]
    #[DataProvider('readOperations')]
    #[RunInSeparateProcess]
    public function testFailedReadThrows(string $operation): void {
        $this->configureConnection([false]);
        $this->expectException(RuntimeException::class);
        $table = in_array($operation, ['current', 'outdated', 'parse', 'backup'], true) ? 'temp' : ($operation === 'import' ? 'access_log' : 'log_page');
        $this->expectExceptionMessage('Failed to read tracking table "' . $table . '".');
        $this->read($operation);
    }
    
    #[Test]
    #[DataProvider('readOperations')]
    #[RunInSeparateProcess]
    public function testEmptyResultIsSuccessful(string $operation): void {
        $this->configureConnection([$this->mockQueryResult($operation === 'count' ? [['count' => 0]] : [])]);
        $expected = match ($operation) {
            'count', 'rollback', 'parse', 'import' => 0,
            'backup' => null,
            default => []
        };
        $this->assertSame($expected, $this->read($operation));
    }
    
    /** @return iterable<string, array{string}> */
    public static function batchOperations(): iterable {
        yield 'parse' => ['parse'];
        yield 'backup' => ['backup'];
    }
    
    #[Test]
    #[DataProvider('batchOperations')]
    #[RunInSeparateProcess]
    public function testFailedBatchReadDoesNotWriteOrAdvance(string $operation): void {
        // The ID lookup succeeds, but fetching those records fails. No update or delete may follow.
        $this->configureConnection([$this->mockQueryResult([['id' => 42]]), false]);
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Failed to read tracking table "temp".');
        $this->read($operation);
    }
    
    #[Test]
    #[RunInSeparateProcess]
    public function testMissingConnectionConfigurationThrows(): void {
        Client::clearDefaultAuthority();
        putenv(Client::ENV_CONNECTION_PASSWORD . '=');
        $archive = new Archive(Manager::getDatabase('tracking_test'));
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Failed to read tracking table "temp".');
        $archive->getCurrent();
    }
    
    /** @param list<mysqli_result|false> $results */
    private function configureConnection(array $results): void {
        $this->queryResults = $results;
        $connection = $this->createMock(mysqli::class);
        $connection->method('ping')->willReturn(true);
        $connection->method('query')->willReturnCallback(function (string $sql): mysqli_result|bool {
            if ($sql === 'DO 1') {
                return true;
            }
            
            $this->assertStringStartsWith('SELECT ', $sql);
            $this->assertNotEmpty($this->queryResults, 'Unexpected tracking query.');
            return array_shift($this->queryResults);
        });
        $client = Manager::getClient();
        (new ReflectionProperty(Client::class, 'sqli'))->setValue($client, $connection);
        (new ReflectionProperty(Client::class, 'connected'))->setValue($client, true);
    }
    
    /** @param list<array<string, mixed>> $rows */
    private function mockQueryResult(array $rows): mysqli_result {
        $result = $this->createMock(mysqli_result::class);
        $result->method('fetch_all')->willReturn($rows);
        $result->method('getIterator')->willReturn(new ArrayIterator($rows));
        return $result;
    }
    
    private function read(string $operation): mixed {
        $archive = new Archive(Manager::getDatabase('tracking_test'));
        $log = $archive->getLogTableByURI('/getPage.php');
        return match ($operation) {
            'select' => $log->select([], '', 0, 10),
            'group' => $log->selectGroup('SERVER_NAME', [], ''),
            'count' => $log->selectCount([], ''),
            'rollback' => $log->fixRollback(Manager::getTable('tracking_test', 'temp')),
            'current' => $archive->getCurrent(),
            'outdated' => $archive->getOutdated(),
            'parse' => $archive->parse(),
            'backup' => $archive->backup(),
            'import' => $archive->import(),
            default => throw new RuntimeException('Unknown test operation.')
        };
    }
}
