<?php

declare(strict_types=1);

namespace Larawell\Base\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Larawell\Base\Http\ApiResponse;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Renders any exception in the response envelope. The application decides for which requests,
 * in bootstrap/app.php:
 *
 *     $exceptions->render(fn (Throwable $e, Request $request) => $request->is('api/*')
 *         ? ApiExceptionRenderer::render($e)
 *         : null);
 */
final class ApiExceptionRenderer
{
    /** @var array<int, string> */
    private const array STATUS_CODES = [
        400 => 'bad_request',
        401 => 'unauthenticated',
        403 => 'forbidden',
        404 => 'not_found',
        405 => 'method_not_allowed',
        409 => 'conflict',
        413 => 'payload_too_large',
        419 => 'session_expired',
        422 => 'validation_failed',
        426 => 'upgrade_required',
        429 => 'too_many_requests',
        503 => 'service_unavailable',
    ];

    public static function render(Throwable $exception): JsonResponse
    {
        return match (true) {
            $exception instanceof ApiException => ApiResponse::error(
                $exception->errorCode,
                $exception->getStatusCode(),
                $exception->getMessage() !== '' ? $exception->getMessage() : null,
                $exception->data,
                self::headers($exception),
            ),
            $exception instanceof ValidationException => ApiResponse::error(
                'validation_failed',
                $exception->status,
                data: ['errors' => self::validationErrors($exception)],
            ),
            $exception instanceof AuthenticationException => ApiResponse::error('unauthenticated', 401),
            $exception instanceof AuthorizationException => ApiResponse::error('forbidden', 403),
            $exception instanceof ModelNotFoundException => ApiResponse::error('not_found', 404),
            $exception instanceof HttpExceptionInterface => ApiResponse::error(
                self::STATUS_CODES[$exception->getStatusCode()] ?? ($exception->getStatusCode() >= 500 ? 'server_error' : 'bad_request'),
                $exception->getStatusCode(),
                headers: self::headers($exception),
            ),
            // Unexpected errors never leak details; the exception is reported by the framework as usual.
            default => ApiResponse::error('server_error', 500, data: config('app.debug') ? [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
            ] : []),
        };
    }

    /**
     * Field errors as a list of {code, message}; the code is the failed rule in snake case.
     *
     * @return array<string, list<array{code: string, message: string}>>
     */
    private static function validationErrors(ValidationException $exception): array
    {
        $failed = $exception->validator->failed();
        $errors = [];

        foreach ($exception->errors() as $field => $messages) {
            $rules = array_keys($failed[$field] ?? []);

            foreach (array_values($messages) as $index => $message) {
                $errors[$field][] = [
                    'code' => isset($rules[$index]) ? Str::snake(class_basename((string) $rules[$index])) : 'invalid',
                    'message' => $message,
                ];
            }
        }

        return $errors;
    }

    /**
     * @return array<string, string>
     */
    private static function headers(HttpExceptionInterface $exception): array
    {
        return array_map(static fn (mixed $value): string => is_array($value) ? implode(', ', $value) : (string) $value, $exception->getHeaders());
    }
}
