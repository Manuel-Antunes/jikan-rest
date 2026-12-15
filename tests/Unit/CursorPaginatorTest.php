<?php

namespace Tests\Unit;

use App\Support\CursorPaginator;
use Tests\TestCase;

class CursorPaginatorTest extends TestCase
{
    public function test_make_forward_with_no_cursor(): void
    {
        $items = ['a', 'b', 'c', 'd', 'e'];
        $result = CursorPaginator::makeForward($items, null, 2);

        $this->assertCount(2, $result['items']);
        $this->assertNull($result['firstCursor']);
        $this->assertEquals('b2Zmc2V0OjI=', $result['lastCursor']);
        $this->assertTrue($result['hasMore']);
    }

    public function test_make_forward_with_cursor(): void
    {
        $items = ['a', 'b', 'c', 'd', 'e'];
        $cursor = base64_encode('offset:1');
        $result = CursorPaginator::makeForward($items, $cursor, 2);

        $this->assertCount(2, $result['items']);
        $this->assertEquals('b2Zmc2V0OjA=', $result['firstCursor']);
        $this->assertEquals('b2Zmc2V0OjM=', $result['lastCursor']);
        $this->assertTrue($result['hasMore']);
    }

    public function test_make_backward_with_no_cursor(): void
    {
        $items = ['a', 'b', 'c', 'd', 'e'];
        $result = CursorPaginator::makeBackward($items, null, 2);

        $this->assertCount(2, $result['items']);
        $this->assertNull($result['lastCursor']);
        $this->assertEquals('b2Zmc2V0OjM=', $result['firstCursor']);
        $this->assertTrue($result['hasMore']);
    }

    public function test_make_backward_with_cursor(): void
    {
        $items = ['a', 'b', 'c', 'd', 'e'];
        $cursor = base64_encode('offset:3');
        $result = CursorPaginator::makeBackward($items, $cursor, 2);

        $this->assertCount(2, $result['items']);
        $this->assertEquals('b2Zmc2V0OjM=', $result['firstCursor']);
        $this->assertNull($result['lastCursor']);
        $this->assertTrue($result['hasMore']);
    }

    public function test_make_around_with_no_cursor(): void
    {
        $items = ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j'];
        $result = CursorPaginator::makeAround($items, null, 5);

        $this->assertCount(3, $result['items']);
        $this->assertNull($result['firstCursor']);
        $this->assertEquals('ZXA6Mw==', $result['lastCursor']);
    }

    public function test_make_around_with_cursor(): void
    {
        $items = ['a', 'b', 'c', 'd', 'e', 'f', 'g', 'h', 'i', 'j'];
        $cursor = base64_encode('ep:5');
        $result = CursorPaginator::makeAround($items, $cursor, 5);

        $this->assertCount(5, $result['items']);
    }

    public function test_make_from_array_basic(): void
    {
        $items = ['a', 'b', 'c', 'd', 'e', 'f', 'g'];
        $result = CursorPaginator::makeFromArray($items, null, 3);

        $this->assertCount(3, $result['items']);
        $this->assertEquals('b2Zmc2V0OjM=', $result['lastCursor']);
        $this->assertTrue($result['hasMore']);
    }

    public function test_make_from_array_with_cursor(): void
    {
        $items = ['a', 'b', 'c', 'd', 'e', 'f', 'g'];
        $cursor = base64_encode('offset:3');
        $result = CursorPaginator::makeFromArray($items, $cursor, 3);

        $this->assertCount(3, $result['items']);
        $this->assertEquals('b2Zmc2V0OjY=', $result['lastCursor']);
        $this->assertTrue($result['hasMore']);
    }

    public function test_make_forward_with_collection(): void
    {
        $items = collect(['a', 'b', 'c', 'd', 'e']);
        $result = CursorPaginator::makeForward($items, null, 2);

        $this->assertCount(2, $result['items']);
        $this->assertNull($result['firstCursor']);
        $this->assertEquals('b2Zmc2V0OjI=', $result['lastCursor']);
        $this->assertTrue($result['hasMore']);
    }
}
