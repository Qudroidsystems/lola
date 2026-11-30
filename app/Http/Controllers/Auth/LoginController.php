<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Customer (shop) login at /login.
 */
class LoginController extends Controller
{
    use AuthenticatesUsers;

    public function __construct()
    {
        $this->middleware('guest')->except('logout');
    }

    public function showLoginForm()
    {
        return view('auth.customer.login');
    }

    protected function credentials(Request $request)
    {
        return $request->only($this->username(), 'password');
    }

    protected function authenticated(Request $request, $user)
    {
        if (isset($user->is_active) && !$user->is_active) {
            Auth::logout();
            throw ValidationException::withMessages([$this->username() => 'Your account has been deactivated. Please contact us.']);
        }

        if ($user->isStaff()) {
            // Staff who use the shop login still end up in the admin area.
            return redirect()->intended(route('dashboard'));
        }

        return redirect()->intended(route('account'));
    }

    /**
     * Shared logout for customers and staff.
     */
    public function logout(Request $request)
    {
        $wasStaff = optional($request->user())->isStaff();

        $this->guard()->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->wantsJson()) {
            return response()->noContent();
        }

        return $wasStaff
            ? redirect()->route('admin.login')->with('status', 'You have been signed out.')
            : redirect()->route('home')->with('success', 'You have been signed out.');
    }
}
