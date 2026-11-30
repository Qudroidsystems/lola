<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Support\LoginLog;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Customer (shop) sign-in at /login — "web" guard.
 * Staff accounts are refused here; they use /admin/login.
 */
class LoginController extends Controller
{
    use AuthenticatesUsers, SignsOutOneSide;

    public function showLoginForm()
    {
        return view('auth.customer.login');
    }

    protected function guard()
    {
        return Auth::guard('web');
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
            if ($user->isStaff()) {
                LoginLog::record('web', 'blocked', $user, null, 'Staff account used the shop login');
                throw ValidationException::withMessages([
                    $this->username() => 'This is a staff account. Please sign in on the admin login page instead.',
                ]);
            }
            if (isset($user->is_active) && !$user->is_active) {
                LoginLog::record('web', 'blocked', $user, null, 'Account deactivated');
                throw ValidationException::withMessages([$this->username() => 'Your account has been deactivated. Please contact us.']);
            }
        }

        return $this->guard()->attempt($this->credentials($request), $request->boolean('remember'));
    }

    protected function authenticated(Request $request, $user)
    {
        return redirect()->intended(route('account'))->with('success', 'Welcome back, ' . \Illuminate\Support\Str::before($user->name, ' ') . '!');
    }

    public function logout(Request $request)
    {
        $this->signOut($request, 'web');

        if ($request->wantsJson()) {
            return response()->noContent();
        }

        return redirect()->route('home')->with('success', 'You have been signed out.');
    }
}
