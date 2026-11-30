<?php

namespace App\Providers;

use App\Services\CartService;
use App\Support\Store;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        require_once app_path('Support/helpers.php');

        $this->app->scoped(CartService::class, fn () => new CartService());
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        // Storefront header: mini cart + store identity.
        View::composer(['frontend.*', 'layouts.auth'], function ($view) {
            $cart = app(CartService::class);
            try {
                $lines = $cart->lines();
            } catch (\Throwable $e) {
                $lines = collect();
            }
            $req = request();
            if (!$req->attributes->has('_wish_ids')) {
                try {
                    $req->attributes->set('_wish_ids', auth()->check() ? auth()->user()->wishlistItems()->pluck('product_id')->all() : []);
                } catch (\Throwable $e) {
                    $req->attributes->set('_wish_ids', []);
                }
            }
            $wishIds = $req->attributes->get('_wish_ids');
            $view->with([
                'wishIds'   => $wishIds,
                'cartLines' => $lines,
                'cartCount' => (int) $lines->sum('quantity'),
                'cartTotal' => (float) $lines->sum('line_total'),
                'storeName' => Store::name(),
            ]);
        });

        // Available in every view (admin + shop).
        View::composer('*', function ($view) {
            $req = request();
            if (!$req->attributes->has('_store_name')) {
                $req->attributes->set('_store_name', Store::name());
            }
            $view->with('storeName', $req->attributes->get('_store_name'));
        });
    }
}
