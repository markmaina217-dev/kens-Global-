<?php

namespace App\Providers;

use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        PasswordRule::defaults(fn () => PasswordRule::min(12)->mixedCase()->numbers()->symbols());
    }
}
