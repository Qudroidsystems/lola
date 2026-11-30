<?php

namespace App\Http\Controllers\Auth;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Signing out of the shop must not sign you out of the admin (and vice versa),
 * so we only wipe the whole session when nobody is left signed in.
 */
trait SignsOutOneSide
{
    protected function signOut(Request $request, string $guard): void
    {
        Auth::guard($guard)->logout();

        $other = $guard === 'admin' ? 'web' : 'admin';
        if (Auth::guard($other)->check()) {
            $request->session()->regenerate();
        } else {
            $request->session()->invalidate();
        }
        $request->session()->regenerateToken();
    }
}
