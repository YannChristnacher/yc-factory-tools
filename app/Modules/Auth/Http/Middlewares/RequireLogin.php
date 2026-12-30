<?php

namespace App\Modules\Auth\Http\Middlewares;

use Closure;
use Illuminate\Auth\Middleware\Authenticate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Added to the "web" group, so that a new route is protected without declaring anything.
 */
class RequireLogin extends Authenticate
{
    /**
     * @param  Request  $request
     * @param  Closure(Request): Response  $next
     * @param  string  ...$guards
     */
    public function handle($request, Closure $next, ...$guards): Response
    {
        if ($request->is('auth/*')) {
            return $next($request);
        }

        return parent::handle($request, $next, ...$guards);
    }
}
