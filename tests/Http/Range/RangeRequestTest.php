<?php
declare(strict_types = 1);

namespace Slothsoft\Farah\Http\Range;

use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * RangeRequestTest
 *
 * @see RangeRequest
 *
 * @internal
 */
final class RangeRequestTest extends TestCase {
    
    #[Test]
    public function testClassExists(): void {
        $this->assertTrue(class_exists(RangeRequest::class), 'Failed to load class ' . RangeRequest::class . '.');
    }
    
    #[Test]
    public function testMultipleRangesResolveInOrderAndOmitUnsatisfiableMembers(): void {
        $request = RangeRequest::parse('BYTES= 2-99, 99-, -4, , 0-0, -0');
        $this->assertNotNull($request);
        $this->assertSame(5, $request->getRangeCount());
        $ranges = $request->resolve(10);
        $this->assertSame(['bytes 2-9/10', 'bytes 6-9/10', 'bytes 0-0/10'], array_map(static fn(ByteRange $range): string => $range->getContentRange(), $ranges));
        $this->assertSame([8, 4, 1], array_map(static fn(ByteRange $range): int => $range->getLength(), $ranges));
        $this->assertSame([], $request->resolve(0));
    }
    
    #[Test]
    public function testOversizedEndIsClippedAtTheNativeLimit(): void {
        $request = RangeRequest::parse('bytes=0-' . PHP_INT_MAX . '0');
        $this->assertNotNull($request);
        $range = $request->resolve(PHP_INT_MAX)[0];
        $this->assertSame(PHP_INT_MAX, $range->getLength());
        $this->assertSame('bytes 0-' . (PHP_INT_MAX - 1) . '/' . PHP_INT_MAX, $range->getContentRange());
    }
    
    #[Test]
    #[DataProvider('invalidProvider')]
    public function testInvalidRequestsAreIgnored(string $header): void {
        $this->assertNull(RangeRequest::parse($header));
    }
    
    /**
     * @return iterable<array{0: string}>
     */
    public static function invalidProvider(): iterable {
        foreach (['items=0-1', 'bytes=', 'bytes=,,,', 'bytes=-', 'bytes=2-1', 'bytes=1-2,x', 'bytes=+1-2', 'bytes=1.0-2', "bytes=0-1\n", 'bytes=0 - 1'] as $value) {
            yield [$value];
        }
    }
    
    #[Test]
    #[DataProvider('invalidRangeProvider')]
    public function testResolvedRangeMustFitRepresentation(int $start, int $end, int $size): void {
        $this->expectException(InvalidArgumentException::class);
        new ByteRange($start, $end, $size);
    }
    
    /**
     * @return iterable<array{0: int, 1: int, 2: int}>
     */
    public static function invalidRangeProvider(): iterable {
        yield [-1, 1, 10];
        yield [2, 1, 10];
        yield [0, 10, 10];
        yield [0, 0, 0];
    }
}
