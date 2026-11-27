<?php

declare(strict_types=1);

namespace Larawell\Base\Providers;

use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

final class BaseServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('base')
            ->hasConfigFile()
            ->hasTranslations();
    }
}
