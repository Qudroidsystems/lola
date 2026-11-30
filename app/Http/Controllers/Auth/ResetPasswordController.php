<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class ResetPasswordController extends Controller
{
    use ResetsPasswords;

    /** Staff are signed in to the admin, customers to the shop. */
    protected function resetPassword($user, $password)
    {
        $this->setUserPassword($user, $password);
        $user->setRememberToken(\Illuminate\Support\Str::random(60));
        $user->save();
        event(new \Illuminate\Auth\Events\PasswordReset($user));

        if (!isset($user->is_active) || $user->is_active) {
            \Illuminate\Support\Facades\Auth::guard($user->isStaff() ? 'admin' : 'web')->login($user);
        }
    }

    public function showResetForm(Request $request)
    {
        $token = $request->route()->parameter('token');

        return view('auth.passwords.reset', [
            'token'   => $token,
            'email'   => $request->email,
            'isAdmin' => $request->boolean('admin'),
        ]);
    }

    protected function rules()
    {
        return [
            'token'    => 'required',
            'email'    => 'required|email',
            'password' => ['required', 'confirmed', Password::min(8)->letters()->numbers()],
        ];
    }

    public function redirectPath()
    {
        if (\Illuminate\Support\Facades\Auth::guard('admin')->check()) {
            return route('dashboard');
        }
        return \Illuminate\Support\Facades\Auth::guard('web')->check() ? route('account') : route('login');
    }

    protected function sendResetResponse(Request $request, $response)
    {
        return redirect($this->redirectPath())->with('success', 'Your password has been reset and you are now signed in.');
    }
}
