<?php

namespace App\Modules\Administration\Http\Middlewares;

use App\Modules\Auth\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs before the models of the URL are loaded: a 404 would reveal which ones exist.
 */
class RequireAdmin
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->hasRole(UserRole::Admin) ?? false, 403);

        return $next($request);
    }
}
