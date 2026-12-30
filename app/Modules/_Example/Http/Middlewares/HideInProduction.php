<?php

namespace App\Modules\_Example\Http\Middlewares;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The routes stay registered in production, otherwise Wayfinder would not
 * generate the files the front module imports and the build would fail.
 */
class HideInProduction
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(app()->isProduction(), 404);

        return $next($request);
    }
}
