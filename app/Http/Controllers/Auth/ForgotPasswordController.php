<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;

class ForgotPasswordController extends Controller
{
    use SendsPasswordResetEmails;

    public function __construct()
    {
        $this->middleware('guest');
    }

    public function showLinkRequestForm(Request $request)
    {
        return view('auth.passwords.email', ['isAdmin' => $request->routeIs('admin.*') || $request->boolean('admin')]);
    }

    public function sendResetLinkEmail(Request $request)
    {
        $this->validateEmail($request);

        try {
            $response = $this->broker()->sendResetLink($this->credentials($request));
        } catch (\Throwable $e) {
            Log::error('Password reset email failed: ' . $e->getMessage());
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'We could not send the email right now. Please try again shortly or contact support.']);
        }

        // Same message whether or not the email exists, so accounts can't be probed.
        if (in_array($response, [Password::RESET_LINK_SENT, Password::INVALID_USER], true)) {
            return back()->with('status', 'If an account exists for that email, a password reset link is on its way. Check your inbox (and spam folder).');
        }

        return back()->withInput($request->only('email'))->withErrors(['email' => trans($response)]);
    }
}
