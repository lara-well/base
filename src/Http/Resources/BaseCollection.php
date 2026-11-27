<?php

declare(strict_types=1);

namespace Larawell\Base\Http\Resources;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * A list for the "data" of the envelope with one shape for every kind of pagination:
 *
 *     {"items": [...], "meta": {...}}
 *
 * - cursor pagination: count, per_page, next_cursor, prev_cursor, has_more
 * - page pagination: count, per_page, total, current_page, last_page
 * - a plain collection: count
 *
 *     final class PostCollection extends BaseCollection
 *     {
 *         public $collects = PostResource::class;
 *     }
 *
 *     return ApiResponse::success(new PostCollection($posts->cursorPaginate(20)));
 */
abstract class BaseCollection extends ResourceCollection
{
    /**
     * @return array{items: mixed, meta: array<string, mixed>}
     */
    public function toArray(Request $request): array
    {
        return [
            'items' => $this->collection,
            'meta' => $this->meta(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function meta(): array
    {
        $paginator = $this->resource;

        return match (true) {
            $paginator instanceof CursorPaginator => [
                'count' => $this->count(),
                'per_page' => $paginator->perPage(),
                'next_cursor' => $paginator->nextCursor()?->encode(),
                'prev_cursor' => $paginator->previousCursor()?->encode(),
                'has_more' => $paginator->hasMorePages(),
            ],
            $paginator instanceof LengthAwarePaginator => [
                'count' => $this->count(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
            ],
            default => ['count' => $this->count()],
        };
    }
}
