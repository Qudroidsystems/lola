<?php

namespace App\Http\Middleware;

use App\Support\Store;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Guards the admin area. Admin pages use the separate "admin" sign-in, so a
 * customer session (even an open one in the same browser) never gets in.
 * Guests go to the ADMIN login.
 */
class EnsureUserIsStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        Auth::shouldUse('admin');
        Store::useBaseCurrency();

        $guard = Auth::guard('admin');
        $user = $guard->user();

        if (!$user) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Unauthenticated.'], 401);
            }
            return redirect()->guest(route('admin.login'));
        }

        if (!$user->isStaff() || (isset($user->is_active) && !$user->is_active)) {
            $guard->logout();
            $request->session()->regenerateToken();
            $message = $user->isStaff()
                ? 'Your account has been deactivated.'
                : 'That account no longer has admin access.';
            if ($request->expectsJson()) {
                return response()->json(['message' => $message], 403);
            }
            return redirect()->route('admin.login')->withErrors(['email' => $message]);
        }

        return $next($request);
    }
}
