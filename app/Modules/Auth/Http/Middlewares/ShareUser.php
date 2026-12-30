<?php

namespace App\Modules\Auth\Http\Middlewares;

use App\Modules\Auth\Http\Resources\UserResource;
use Closure;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends the user to every page. HandleInertiaRequests cannot do it: Core must not depend on a module.
 */
class ShareUser
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        Inertia::share('auth', fn (): array => [
            'user' => $request->user()?->toResource(UserResource::class)->resolve($request),
        ]);

        return $next($request);
    }
}
