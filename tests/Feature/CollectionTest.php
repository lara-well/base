<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Pagination\Cursor;
use Illuminate\Pagination\CursorPaginator;
use Illuminate\Pagination\LengthAwarePaginator;
use Larawell\Base\Http\ApiResponse;
use Larawell\Base\Tests\Fixtures\ItemCollection;

/** @return list<array{id: int}> */
function items(int $count): array
{
    return array_map(static fn (int $id): array => ['id' => $id], range(1, $count));
}

it('describes cursor pagination with the next cursor', function (): void {
    // Three items for two per page: there is a next page.
    $paginator = new CursorPaginator(items(3), 2, null, ['parameters' => ['id']]);

    $data = (new ItemCollection($paginator))->toArray(new Request);

    expect($data['items'])->toHaveCount(2)
        ->and($data['meta'])->toMatchArray(['count' => 2, 'per_page' => 2, 'prev_cursor' => null, 'has_more' => true])
        ->and(Cursor::fromEncoded($data['meta']['next_cursor'])?->parameter('id'))->toBe(2);
});

it('marks the last page of cursor pagination', function (): void {
    $paginator = new CursorPaginator(items(2), 2, null, ['parameters' => ['id']]);

    expect((new ItemCollection($paginator))->toArray(new Request)['meta'])
        ->toMatchArray(['count' => 2, 'next_cursor' => null, 'has_more' => false]);
});

it('describes page pagination with totals', function (): void {
    $paginator = new LengthAwarePaginator(items(2), 5, 2, 2);

    expect((new ItemCollection($paginator))->toArray(new Request)['meta'])
        ->toBe(['count' => 2, 'per_page' => 2, 'total' => 5, 'current_page' => 2, 'last_page' => 3]);
});

it('counts a plain collection', function (): void {
    expect((new ItemCollection(collect(items(3))))->toArray(new Request)['meta'])->toBe(['count' => 3]);
});

it('fits into the envelope as items and meta', function (): void {
    $response = ApiResponse::success(new ItemCollection(collect(items(2))));

    expect(json_decode((string) $response->getContent(), true))->toBe([
        'type' => 'success',
        'code' => 'ok',
        'data' => ['items' => [['id' => 1], ['id' => 2]], 'meta' => ['count' => 2]],
    ]);
});
