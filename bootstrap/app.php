<?php

use App\Modules\Administration\Http\Middlewares\RequireAdmin;
use App\Modules\Auth\Http\Middlewares\RequireLogin;
use App\Modules\Auth\Http\Middlewares\ShareUser;
use App\Modules\Core\Http\Middlewares\HandleInertiaRequests;
use App\Modules\Core\Services\AlertService;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // Laravel only looks for commands in app/Console/Commands.
    ->withCommands(glob(__DIR__.'/../app/Modules/*/Console/Commands') ?: [])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            HandleInertiaRequests::class,
            ShareUser::class,
            RequireLogin::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
        // Logs out the other devices when the password changes.
        $middleware->authenticateSessions();
        // Laravel runs the login check early. Inertia must run before it, to adapt its redirection.
        $middleware->prependToPriorityList(AuthenticatesRequests::class, HandleInertiaRequests::class);
        $middleware->prependToPriorityList(SubstituteBindings::class, RequireAdmin::class);
        $middleware->redirectTo(
            guests: fn (): string => route('auth.login'),
            users: fn (): string => route('home'),
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        // A form left open for too long: Laravel would show an error page.
        $exceptions->render(function (HttpException $exception, Request $request): ?RedirectResponse {
            if ($exception->getStatusCode() !== 419 || $request->expectsJson()) {
                return null;
            }

            app(AlertService::class)->error('La page avait expiré. Veuillez réessayer.');

            return back(303);
        });
    })->create();
