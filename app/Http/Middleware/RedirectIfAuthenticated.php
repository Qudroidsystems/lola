<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Login/register pages: send people who are already signed in on THAT side
 * (shop or admin) to their home page. Being signed in on the other side doesn't count.
 */
class RedirectIfAuthenticated
{
    public function handle(Request $request, Closure $next, string ...$guards): Response
    {
        $guards = empty($guards) ? ['web'] : $guards;

        foreach ($guards as $guard) {
            if (Auth::guard($guard)->check()) {
                return redirect($guard === 'admin' ? route('dashboard') : route('account'));
            }
        }

        return $next($request);
    }
}
