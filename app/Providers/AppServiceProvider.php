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
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Model::shouldBeStrict(!app()->isProduction());

        // Admin user minden Policy-t megkerül; nyers attribútumot olvasunk strict mode miatt
        Gate::before(function (User $user) {
            return ($user->getAttributes()['is_admin'] ?? 0) ? true : null;
        });
    }
}
