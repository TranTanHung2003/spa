<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSupportAuthenticated
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(
            $request->session()->get('support_authenticated')
                && $request->user() instanceof User
                && $request->user()->email === config('spa.support_email'),
            403,
        );

        return $next($request);
    }
}
