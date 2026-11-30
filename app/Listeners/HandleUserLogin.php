<?php

namespace App\Listeners;

use App\Services\CartService;
use App\Support\LoginLog;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Support\Facades\Schema;

class HandleUserLogin
{
    public function __construct(private CartService $cart)
    {
    }

    public function handle(Login|Failed|Logout $event): void
    {
        if ($event instanceof Failed) {
            LoginLog::record($event->guard, 'failed', $event->user, $event->credentials['email'] ?? null);
            return;
        }
        if ($event instanceof Logout) {
            if ($event->user) {
                LoginLog::record($event->guard, 'logout', $event->user);
            }
            return;
        }

        $user = $event->user;

        // Only shoppers have a bag to carry over.
        if ($event->guard === 'web') {
            try {
                $this->cart->mergeGuestInto($user);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        if (Schema::hasColumn('users', 'last_login_at')) {
            $user->forceFill(array_filter([
                'last_login_at' => now(),
                'last_login_ip' => Schema::hasColumn('users', 'last_login_ip') ? request()->ip() : null,
            ]))->saveQuietly();
        }

        LoginLog::record($event->guard, 'success', $user);
    }
}
