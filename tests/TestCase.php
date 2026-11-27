<?php

declare(strict_types=1);

namespace Larawell\Base\Tests;

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Exceptions\Handler;
use Larawell\Base\Exceptions\ApiExceptionRenderer;
use Larawell\Base\Providers\BaseServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Throwable;

abstract class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [BaseServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('a', 32)));
        $app['config']->set('app.debug', false);
    }

    /**
     * What an application does in bootstrap/app.php: every exception is answered in the envelope.
     */
    protected function setUp(): void
    {
        parent::setUp();

        $handler = $this->app->make(ExceptionHandler::class);

        if ($handler instanceof Handler) {
            $handler->renderable(static fn (Throwable $exception) => ApiExceptionRenderer::render($exception));
        }
    }
}
