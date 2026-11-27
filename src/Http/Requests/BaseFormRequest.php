<?php

declare(strict_types=1);

namespace Larawell\Base\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Base of API form requests. A failed validation or authorization throws the framework
 * exceptions, which ApiExceptionRenderer answers as 422 validation_failed and 403 forbidden.
 *
 * Authorization belongs to policies (controller, route middleware), so a request is allowed
 * unless it overrides authorize().
 */
abstract class BaseFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    abstract public function rules(): array;
}
