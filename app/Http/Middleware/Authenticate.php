<?php

namespace App\Http\Middleware;

use Illuminate\Auth\Middleware\Authenticate as Middleware;
use Illuminate\Http\Request;

class Authenticate extends Middleware
{
    /**
     * Customers who are not signed in always land on the CUSTOMER login.
     * (Admin pages use the "staff" middleware, which sends guests to the admin login.)
     */
    protected function redirectTo(Request $request): ?string
    {
        if ($request->expectsJson()) {
            return null;
        }
        return route('login');
    }
}
