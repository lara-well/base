<?php

declare(strict_types=1);

namespace Larawell\Base\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Larawell\Base\Http\ApiResponse;

/**
 * Base of API controllers: policy checks ($this->authorize()) and answers in the envelope.
 * Errors are thrown (ApiException, validation, authorization), never built by hand.
 */
abstract class BaseController extends Controller
{
    use AuthorizesRequests;

    protected function success(mixed $data = null, string $code = 'ok', int $status = 200): JsonResponse
    {
        return ApiResponse::success($data, $code, $status);
    }

    /** 201 for a record that was just created. */
    protected function created(mixed $data = null, string $code = 'created'): JsonResponse
    {
        return ApiResponse::success($data, $code, 201);
    }
}
