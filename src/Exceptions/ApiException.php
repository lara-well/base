<?php

declare(strict_types=1);

namespace Larawell\Base\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * An expected API error with a stable machine-readable code, e.g. 409 record_conflict.
 * Extend it per error of your domain; ApiExceptionRenderer puts it into the envelope.
 */
class ApiException extends HttpException
{
    /**
     * @param  string|null  $message  translated text for people; null = the message of the code
     * @param  array<string, mixed>  $data
     * @param  array<string, string>  $headers
     */
    public function __construct(
        public readonly string $errorCode,
        int $status,
        ?string $message = null,
        public readonly array $data = [],
        array $headers = [],
    ) {
        parent::__construct($status, $message ?? '', headers: $headers);
    }
}
