<?php

use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\ResolveWorkspaceContext;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'workspace' => ResolveWorkspaceContext::class,
            'platform' => EnsurePlatformAdmin::class,
        ]);

        // Safety headers on every rendered web response.
        $middleware->web(append: [
            SecurityHeaders::class,
        ]);

        // Resolve the tenant before implicit route model binding runs, otherwise
        // the fail-closed scope would reject records from the active workspace.
        $middleware->prependToPriorityList(
            before: SubstituteBindings::class,
            prepend: ResolveWorkspaceContext::class,
        );

        $middleware->redirectGuestsTo(fn (): string => route('login'));
        $middleware->redirectUsersTo(fn (): string => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
