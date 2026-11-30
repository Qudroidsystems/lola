<?php

use App\Support\Store;

if (!function_exists('money')) {
    /** Format an amount in the store currency, e.g. money(1500) => ₦1,500.00 */
    function money($amount, bool $withSymbol = true): string
    {
        return Store::money($amount, $withSymbol);
    }
}

if (!function_exists('store_setting')) {
    function store_setting(string $key, $default = null)
    {
        return Store::get($key, $default);
    }
}

if (!function_exists('product_image')) {
    /** Public URL for a stored product/category image path, with a placeholder fallback. */
    function product_image(?string $path): string
    {
        if (!$path) {
            return asset('admin-theme/images/placeholder.svg');
        }
        if (preg_match('#^https?://#', $path)) {
            return $path;
        }
        return asset(ltrim($path, '/'));
    }
}

if (!function_exists('role_color')) {
    /**
     * Bootstrap colour for a role badge. Accepts new values ("primary") and the
     * old stored format ("badge badge-light").
     */
    function role_color(?string $badge): string
    {
        $c = strtolower(trim(preg_replace('/^.*badge-/', '', (string) $badge)));
        $c = $c === 'light' ? 'secondary' : $c;
        return in_array($c, ['primary', 'secondary', 'success', 'info', 'warning', 'danger', 'dark'], true) ? $c : 'primary';
    }
}
