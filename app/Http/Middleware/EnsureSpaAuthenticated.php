<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSpaAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->session()->get('spa_authenticated'), 401);

        return $next($request);
    }
}
