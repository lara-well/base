# lara-well/base

Base classes of a Laravel JSON API: one response envelope, one way to render errors, and the base controller, form request and collection that go with them.

## Install
```bash
composer require lara-well/base
```

## The envelope
Every answer has the same shape:

```json
{"type": "success", "code": "ok", "data": {"id": "01J…"}}
{"type": "error", "code": "validation_failed", "message": "Some fields need your attention.", "data": {"errors": {"email": [{"code": "email", "message": "…"}]}}}
```

`code` is a stable machine-readable string for the client; `message` is a translated text for people.

```php
use Larawell\Base\Http\ApiResponse;

return ApiResponse::success($data);                       // 200 ok
return ApiResponse::success($data, 'created', 201);
```

## Errors are thrown, never built by hand
Register the renderer in `bootstrap/app.php` for the requests of your API:

```php
use Larawell\Base\Exceptions\ApiExceptionRenderer;

->withExceptions(function (Exceptions $exceptions): void {
    $exceptions->render(fn (Throwable $e, Request $request) => $request->is('api/*')
        ? ApiExceptionRenderer::render($e)
        : null);
})
```

It answers validation (422 `validation_failed` with `{code, message}` per field), authentication (401 `unauthenticated`), authorization (403 `forbidden`), missing models and routes (404 `not_found`), other HTTP errors by status and anything unexpected as 500 `server_error` without details (details only with `app.debug`).

An expected error of your domain is an exception with its own code:

```php
use Larawell\Base\Exceptions\ApiException;

final class FeatureDisabled extends ApiException
{
    public function __construct(string $feature)
    {
        parent::__construct('feature_disabled', 403, __('features.disabled'), ['feature' => $feature]);
    }
}
```

## Messages
The texts of the built-in codes ship in English and Slovak (`base::errors.*`, neutral, formal address). To use your own wording put your translation group first in `config/base.php`; codes it does not have fall through to the package:

```php
'errors' => ['translations' => ['app::errors', 'base::errors']],
```

## Base classes
```php
use Larawell\Base\Http\Controllers\BaseController;   // $this->authorize(), $this->success(), $this->created()
use Larawell\Base\Http\Requests\BaseFormRequest;     // allowed unless authorize() is overridden; rules() is required
use Larawell\Base\Http\Resources\BaseCollection;     // {"items": [...], "meta": {...}}
```

`BaseCollection` gives every list one shape, whatever the pagination:

| Paginator | `meta` |
|---|---|
| cursor (`cursorPaginate`) | `count`, `per_page`, `next_cursor`, `prev_cursor`, `has_more` |
| page (`paginate`) | `count`, `per_page`, `total`, `current_page`, `last_page` |
| none | `count` |

```php
final class PostCollection extends BaseCollection
{
    public $collects = PostResource::class;
}

return ApiResponse::success(new PostCollection(Post::query()->cursorPaginate(20)));
```

## Keys of the database tables
The type of generated primary keys, and of the keys that reference them (for example users), comes from one config value, `base.database.key_type` (env `DB_KEY_TYPE`): `ulid` (default), `uuid` or `id` (auto-increment big integer). Set it before the first migration; changing it later needs a data migration.

```php
use Larawell\Base\Database\Concerns\HasKey;
use Larawell\Base\Database\Keys;

Schema::create('posts', function (Blueprint $table): void {
    Keys::primary($table);                                  // id
    Keys::foreign($table, 'user_id')->constrained('users'); // foreignUlid / foreignUuid / foreignId
    Keys::column($table, 'created_by')->nullable();         // plain column of the key type
    Keys::nullableMorphs($table, 'subject');                // also Keys::morphs()
});

final class Post extends Model
{
    use HasKey; // instead of HasUlids
}
```

`Larawell\Base\Database\KeyType` is the enum behind it: `KeyType::current()`, `generate()` (null for `id`), `isValid($value)` and `validationRule()` (`ulid`, `uuid` or `integer`).

## Testing
```bash
composer test && composer analyse && composer format
```
