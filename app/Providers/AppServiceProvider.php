<?php

namespace App\Providers;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Lazy loading, unknown attributes and dropped attributes are bugs, so fail loudly while developing.
        Model::shouldBeStrict(! $this->app->isProduction());

        Password::defaults(fn (): Password => Password::min(10)->letters()->numbers());
    }
}
