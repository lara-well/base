<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Larawell\Base\Exceptions\ApiException;
use Larawell\Base\Http\ApiResponse;
use Larawell\Base\Tests\Fixtures\ItemController;

beforeEach(function (): void {
    Route::middleware('api')->prefix('api')->group(function (): void {
        Route::get('items', [ItemController::class, 'index']);
        Route::post('items', [ItemController::class, 'store']);
        Route::get('secret', [ItemController::class, 'secret']);
        Route::get('conflict', fn () => throw new ApiException('record_conflict', 409, data: ['version' => 7], headers: ['Retry-After' => '3']));
        Route::get('custom', fn () => throw new ApiException('feature_disabled', 403, 'This feature is switched off.'));
        Route::get('crash', fn () => throw new RuntimeException('database password is hunter2'));
        Route::get('protected', fn () => ApiResponse::success())->middleware('auth');
        Route::get('teapot', fn () => abort(418));
    });
});

it('wraps a success in the envelope', function (): void {
    $this->getJson('/api/items')
        ->assertOk()
        ->assertExactJson(['type' => 'success', 'code' => 'ok', 'data' => ['hello' => 'world']]);
});

it('answers 201 created from the base controller', function (): void {
    $this->postJson('/api/items', ['email' => 'jana@example.test', 'age' => 3])
        ->assertCreated()
        ->assertExactJson(['type' => 'success', 'code' => 'created', 'data' => ['email' => 'jana@example.test', 'age' => 3]]);
});

it('sends diacritics and slashes as they are', function (): void {
    expect(ApiResponse::success(['text' => 'Žaba /s/abc'])->getContent())->toContain('Žaba /s/abc');
});

it('returns validation errors of a base form request with a code and a message per field', function (): void {
    $response = $this->postJson('/api/items', ['email' => 'nope']);

    $response->assertUnprocessable()
        ->assertJsonPath('type', 'error')
        ->assertJsonPath('code', 'validation_failed')
        ->assertJsonPath('message', 'Some fields need your attention.')
        ->assertJsonPath('data.errors.email.0.code', 'email')
        ->assertJsonPath('data.errors.age.0.code', 'required');

    expect($response->json('data.errors.age.0.message'))->toContain('required');
});

it('renders a failed policy check of the base controller as 403 forbidden', function (): void {
    $this->getJson('/api/secret')
        ->assertForbidden()
        ->assertJsonPath('code', 'forbidden')
        ->assertJsonPath('message', 'You are not allowed to do this.');
});

it('renders a guest on a protected route as 401 unauthenticated', function (): void {
    $this->getJson('/api/protected')->assertUnauthorized()->assertJsonPath('code', 'unauthenticated');
});

it('renders an unknown route as 404 not_found', function (): void {
    $this->getJson('/api/missing')->assertNotFound()->assertJsonPath('code', 'not_found')->assertJsonPath('data', null);
});

it('renders an expected error with its code, status, data and headers', function (): void {
    $this->getJson('/api/conflict')
        ->assertStatus(409)
        ->assertJsonPath('code', 'record_conflict')
        ->assertJsonPath('data.version', 7)
        ->assertHeader('Retry-After', '3');
});

it('keeps the message an exception brings', function (): void {
    $this->getJson('/api/custom')->assertForbidden()->assertJsonPath('message', 'This feature is switched off.');
});

it('falls back to the generic message for a code without a translation', function (): void {
    $this->getJson('/api/conflict')->assertJsonPath('message', 'Something went wrong on our side. Please try again later.');
});

it('maps a status without a code of its own to bad_request', function (): void {
    $this->getJson('/api/teapot')->assertStatus(418)->assertJsonPath('code', 'bad_request');
});

it('never leaks details of an unexpected error', function (): void {
    $response = $this->getJson('/api/crash');

    $response->assertStatus(500)->assertJsonPath('code', 'server_error')->assertJsonPath('data', null);
    expect($response->getContent())->not->toContain('hunter2');
});

it('shows the exception while debugging', function (): void {
    config(['app.debug' => true]);

    $this->getJson('/api/crash')
        ->assertStatus(500)
        ->assertJsonPath('data.exception', RuntimeException::class)
        ->assertJsonPath('data.message', 'database password is hunter2');
});

it('translates messages into the locale of the request', function (): void {
    app()->setLocale('sk');

    expect(ApiResponse::message('not_found'))->toBe('To, čo hľadáte, sme nenašli.');
});

it('lets the application word the messages first', function (): void {
    app('translator')->addLines(['errors.not_found' => 'Nothing here, friend.'], 'en', 'app');
    config(['base.errors.translations' => ['app::errors', 'base::errors']]);

    expect(ApiResponse::message('not_found'))->toBe('Nothing here, friend.')
        // A code the application does not word falls through to the package.
        ->and(ApiResponse::message('forbidden'))->toBe('You are not allowed to do this.');
});
