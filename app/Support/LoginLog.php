<?php

namespace App\Support;

use App\Models\LoginActivity;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Records every sign-in attempt so the admin can see who signed in, where
 * (shop or admin), how (password or Google) and from which device.
 */
class LoginLog
{
    private static ?bool $ready = null;

    public static function record(string $guard, string $status, ?User $user = null, ?string $email = null, ?string $note = null): void
    {
        try {
            if (self::$ready === null) {
                self::$ready = Schema::hasTable('login_activities');
            }
            if (!self::$ready) {
                return;
            }
            $request = request();
            LoginActivity::create([
                'user_id'    => $user?->id,
                'email'      => strtolower((string) ($email ?? $user?->email)) ?: null,
                'area'       => $guard === 'admin' ? 'admin' : 'shop',
                'account'    => $user ? ($user->isStaff() ? 'admin' : 'customer') : null,
                'method'     => $request->attributes->get('login_method', 'password'),
                'status'     => $status,
                'note'       => $note,
                'ip'         => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Could not record login activity: ' . $e->getMessage());
        }
    }
}
