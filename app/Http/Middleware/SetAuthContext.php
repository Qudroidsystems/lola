<?php

namespace App\Http\Middleware;

use App\Support\Store;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs on every web request, before any route middleware.
 *
 * The shop and the admin use two separate sign-ins (guards):
 *   - "web"   → customers (storefront, /login, Google)
 *   - "admin" → staff (admin area, /admin/login)
 *
 * Every request starts on the customer guard; the "staff" route middleware
 * switches admin pages over to the admin guard.
 */
class SetAuthContext
{
    public function handle(Request $request, Closure $next): Response
    {
        Auth::shouldUse('web');
        Store::useShopperCurrency();

        // A staff account can never be a shop session (e.g. sessions created
        // before the sign-ins were separated, or a customer later given a staff role).
        // A customer the admin has deactivated is signed out too.
        $web = Auth::guard('web');
        if ($web->check()) {
            $user = $web->user();
            if ($user->isStaff() || (isset($user->is_active) && !$user->is_active)) {
                $web->logout();
                $request->session()->regenerateToken();
            }
        }

        return $next($request);
    }
}
