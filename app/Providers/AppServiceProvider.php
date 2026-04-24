<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

/**
 * Alkalmazás service provider — strict Eloquent + admin Gate::before bypass.
 */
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
        Model::shouldBeStrict(!app()->isProduction());

        // Admin users bypass every policy check — lets the moderator edit
        // and delete any resource via the existing controllers. Read the raw
        // attributes array to stay safe under Model::shouldBeStrict().
        Gate::before(function (User $user) {
            return ($user->getAttributes()['is_admin'] ?? 0) ? true : null;
        });
    }
}
