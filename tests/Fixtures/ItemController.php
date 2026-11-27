<?php

declare(strict_types=1);

namespace Larawell\Base\Tests\Fixtures;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Larawell\Base\Http\Controllers\BaseController;

final class ItemController extends BaseController
{
    public function index(): JsonResponse
    {
        return $this->success(['hello' => 'world']);
    }

    public function store(StoreItemRequest $request): JsonResponse
    {
        return $this->created($request->validated());
    }

    public function secret(): JsonResponse
    {
        Gate::define('see-secret', static fn (): bool => false);
        $this->authorize('see-secret');

        return $this->success();
    }
}
