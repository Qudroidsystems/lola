<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    /** Keys whose values are stored encrypted. */
    public const SECRET_KEYS = [
        'paystack_secret_key', 'stripe_secret_key', 'stripe_webhook_secret', 'google_client_secret',
    ];

    private const CACHE_KEY = 'store_settings_all';

    public static function allCached(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            try {
                if (!Schema::hasTable('settings')) {
                    return [];
                }
                return static::query()->pluck('value', 'key')->all();
            } catch (\Throwable $e) {
                return [];
            }
        });
    }

    public static function get(string $key, $default = null)
    {
        $all = static::allCached();
        if (!array_key_exists($key, $all) || $all[$key] === null || $all[$key] === '') {
            return $default;
        }
        $value = $all[$key];
        if (in_array($key, self::SECRET_KEYS, true)) {
            try {
                $value = Crypt::decryptString($value);
            } catch (\Throwable $e) {
                return $default;
            }
        }
        return $value;
    }

    public static function put(string $key, $value): void
    {
        if (in_array($key, self::SECRET_KEYS, true) && $value !== null && $value !== '') {
            $value = Crypt::encryptString((string) $value);
        }
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget(self::CACHE_KEY);
    }

    public static function putMany(array $values): void
    {
        foreach ($values as $k => $v) {
            static::put($k, $v);
        }
    }
}
