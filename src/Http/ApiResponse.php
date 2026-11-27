<?php

declare(strict_types=1);

namespace Larawell\Base\Http;

use Illuminate\Http\JsonResponse;

/**
 * The response envelope of an API: {"type": "success"|"error", "code": "...", "data": ...}.
 * Errors add a translated "message". "code" is a stable machine-readable string for the client.
 */
final class ApiResponse
{
    /** Texts with diacritics and URLs are sent as they are, not as escape sequences. */
    private const int JSON_OPTIONS = JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES;

    /** Message of last resort, when no translation group knows the code. */
    private const string FALLBACK_CODE = 'server_error';

    /**
     * @param  array<string, string>  $headers
     */
    public static function success(mixed $data = null, string $code = 'ok', int $status = 200, array $headers = []): JsonResponse
    {
        return new JsonResponse(['type' => 'success', 'code' => $code, 'data' => $data], $status, $headers, self::JSON_OPTIONS);
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $headers
     */
    public static function error(string $code, int $status, ?string $message = null, array $data = [], array $headers = []): JsonResponse
    {
        return new JsonResponse([
            'type' => 'error',
            'code' => $code,
            'message' => $message ?? self::message($code),
            'data' => $data === [] ? null : $data,
        ], $status, $headers, self::JSON_OPTIONS);
    }

    /**
     * Translated message of an error code: the first configured translation group that knows the
     * code wins (config base.errors.translations), else the generic server error text.
     */
    public static function message(string $code): string
    {
        return self::translate($code) ?? self::translate(self::FALLBACK_CODE) ?? '';
    }

    private static function translate(string $code): ?string
    {
        /** @var list<string> $groups */
        $groups = (array) config('base.errors.translations', ['base::errors']);

        foreach ([...$groups, 'base::errors'] as $group) {
            $key = $group.'.'.$code;
            $message = __($key);

            if (is_string($message) && $message !== $key) {
                return $message;
            }
        }

        return null;
    }
}
