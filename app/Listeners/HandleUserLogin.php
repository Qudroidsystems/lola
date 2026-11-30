<?php

namespace App\Listeners;

use App\Services\CartService;
use Illuminate\Auth\Events\Login;

class HandleUserLogin
{
    public function __construct(private CartService $cart)
    {
    }

    public function handle(Login $event): void
    {
        $user = $event->user;
        try {
            $this->cart->mergeGuestInto($user);
        } catch (\Throwable $e) {
            report($e);
        }
        if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'last_login_at')) {
            $user->forceFill(['last_login_at' => now()])->saveQuietly();
        }
    }
}
