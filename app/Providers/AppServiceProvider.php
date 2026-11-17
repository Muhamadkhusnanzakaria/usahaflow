<?php

namespace App\Providers;

use App\Models\Client;
use App\Models\Workspace;
use App\Policies\ClientPolicy;
use App\Policies\WorkspacePolicy;
use App\Support\WorkspaceContext;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password as PasswordRule;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(WorkspaceContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Workspace::class, WorkspacePolicy::class);
        Gate::policy(Client::class, ClientPolicy::class);

        PasswordRule::defaults(
            fn (): PasswordRule => PasswordRule::min(8)->letters()->numbers(),
        );
    }
}
