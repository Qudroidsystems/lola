<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\LoginLog;
use App\Support\Store;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * "Continue with Google" for customers (sign up + sign in), using Google's
 * OAuth 2.0 / OpenID Connect endpoints directly.
 */
class GoogleController extends Controller
{
    private const AUTH_URL  = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_URL = 'https://oauth2.googleapis.com/token';
    private const USER_URL  = 'https://openidconnect.googleapis.com/v1/userinfo';

    public function redirect(Request $request)
    {
        if (!Store::googleEnabled()) {
            return redirect()->route('login')->withErrors(['email' => 'Google sign-in is not set up yet.']);
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        $query = http_build_query([
            'client_id'     => Store::googleClientId(),
            'redirect_uri'  => route('auth.google.callback'),
            'response_type' => 'code',
            'scope'         => 'openid email profile',
            'state'         => $state,
            'prompt'        => 'select_account',
        ]);

        return redirect()->away(self::AUTH_URL . '?' . $query);
    }

    public function callback(Request $request)
    {
        $expected = $request->session()->pull('google_oauth_state');
        if (!$expected || !hash_equals($expected, (string) $request->query('state'))) {
            return redirect()->route('login')->withErrors(['email' => 'Google sign-in expired. Please try again.']);
        }
        if ($request->filled('error') || !$request->filled('code')) {
            return redirect()->route('login')->withErrors(['email' => 'Google sign-in was cancelled.']);
        }

        try {
            $profile = $this->fetchProfile((string) $request->query('code'));
        } catch (\Throwable $e) {
            Log::error('Google OAuth failed: ' . $e->getMessage());
            return redirect()->route('login')->withErrors(['email' => 'We could not sign you in with Google. Please try again.']);
        }

        if (empty($profile['email']) || empty($profile['email_verified'])) {
            return redirect()->route('login')->withErrors(['email' => 'Your Google account email is not verified.']);
        }

        $request->attributes->set('login_method', 'google');

        $existing = $this->findUser($profile);
        if ($existing && $existing->isStaff()) {
            // Google sign-in is for shoppers only — it must never open the admin.
            LoginLog::record('web', 'blocked', $existing, null, 'Staff account tried Google sign-in');
            return redirect()->route('login')->withErrors(['email' => 'That Google account belongs to a staff member. Staff sign in on the admin login page with email and password.']);
        }

        $isNew = !$existing;
        $user = $existing ? $this->linkGoogle($existing, $profile) : $this->createUser($profile);

        if (isset($user->is_active) && !$user->is_active) {
            LoginLog::record('web', 'blocked', $user, null, 'Account deactivated');
            return redirect()->route('login')->withErrors(['email' => 'Your account has been deactivated. Please contact us.']);
        }

        Auth::guard('web')->login($user, true);
        $request->session()->regenerate();

        return redirect()->intended(route('account'))
            ->with('success', $isNew ? 'Welcome to ' . Store::name() . ', ' . $user->name . '! Your account is ready.' : 'Welcome back, ' . $user->name . '!');
    }

    protected function fetchProfile(string $code): array
    {
        $http = new Client(['timeout' => 15]);

        $token = json_decode((string) $http->post(self::TOKEN_URL, [
            'form_params' => [
                'code'          => $code,
                'client_id'     => Store::googleClientId(),
                'client_secret' => Store::googleClientSecret(),
                'redirect_uri'  => route('auth.google.callback'),
                'grant_type'    => 'authorization_code',
            ],
        ])->getBody(), true);

        if (empty($token['access_token'])) {
            throw new \RuntimeException('No access token returned by Google.');
        }

        return json_decode((string) $http->get(self::USER_URL, [
            'headers' => ['Authorization' => 'Bearer ' . $token['access_token']],
        ])->getBody(), true) ?: [];
    }

    private function findUser(array $profile): ?User
    {
        return User::where('google_id', $profile['sub'])->first()
            ?? User::where('email', strtolower($profile['email']))->first();
    }

    private function linkGoogle(User $user, array $profile): User
    {
        $user->forceFill(array_filter([
            'google_id'         => $user->google_id ?: $profile['sub'],
            'email_verified_at' => $user->email_verified_at ?: now(),
            'avatar'            => $user->avatar && $user->avatar !== 'unnamed.png' ? null : ($profile['picture'] ?? null),
        ]))->save();
        return $user;
    }

    private function createUser(array $profile): User
    {
        $email = strtolower($profile['email']);

        return User::create([
            'name'              => $profile['name'] ?? Str::before($email, '@'),
            'email'             => $email,
            'password'          => Hash::make(Str::random(40)),
            'google_id'         => $profile['sub'],
            'avatar'            => $profile['picture'] ?? null,
            'email_verified_at' => now(),
            'role'              => 'user',
        ]);
    }
}
