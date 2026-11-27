<?php

declare(strict_types=1);

namespace Larawell\Base\Tests\Fixtures;

use Larawell\Base\Http\Requests\BaseFormRequest;

final class StoreItemRequest extends BaseFormRequest
{
    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
            'age' => ['required', 'integer', 'min:1'],
        ];
    }
}
