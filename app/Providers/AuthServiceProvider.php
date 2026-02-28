<?php

namespace App\Providers;

use App\Enums\RoleEnum;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        \App\Models\User::class => \App\Policies\UserPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        Gate::define('is-admin', fn ($user) => $user?->hasRole(RoleEnum::Admin));
        Gate::define('is-editor', fn ($user) => $user?->hasRole(RoleEnum::Editor) || $user?->hasRole(RoleEnum::Admin));
        Gate::define('is-user', fn ($user) => $user !== null);
    }
}
