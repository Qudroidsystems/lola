<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\LoginLog;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Staff sign-in at /admin/login — separate "admin" guard.
 * Customer accounts are refused here.
 */
class AdminLoginController extends Controller
{
    use AuthenticatesUsers, SignsOutOneSide;

    public function showLoginForm()
    {
        return view('auth.admin.login');
    }

    protected function guard()
    {
        return Auth::guard('admin');
    }

    protected function credentials(Request $request)
    {
        return ['email' => strtolower(trim((string) $request->input('email'))), 'password' => $request->input('password')];
    }

    protected function attemptLogin(Request $request)
    {
        $provider = $this->guard()->getProvider();
        $user = $provider->retrieveByCredentials(['email' => $this->credentials($request)['email']]);

        if ($user && $provider->validateCredentials($user, ['password' => $request->input('password')])) {
            if (!$user->isStaff()) {
                LoginLog::record('admin', 'blocked', $user, null, 'Customer account used the admin login');
                throw ValidationException::withMessages([
                    $this->username() => 'This account does not have admin access. Customers should sign in from the shop login.',
                ]);
            }
            if (isset($user->is_active) && !$user->is_active) {
                LoginLog::record('admin', 'blocked', $user, null, 'Account deactivated');
                throw ValidationException::withMessages([$this->username() => 'Your account has been deactivated.']);
            }
        }

        return $this->guard()->attempt($this->credentials($request), $request->boolean('remember'));
    }

    protected function authenticated(Request $request, $user)
    {
        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        $this->signOut($request, 'admin');

        if ($request->wantsJson()) {
            return response()->noContent();
        }

        return redirect()->route('admin.login')->with('status', 'You have been signed out of the admin.');
    }
}
