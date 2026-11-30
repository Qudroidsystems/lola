<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoginActivity extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'email', 'area', 'account', 'method', 'status', 'note', 'ip', 'user_agent'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'success' => 'Signed in',
            'logout'  => 'Signed out',
            'failed'  => 'Wrong password',
            'blocked' => 'Refused',
            default   => ucfirst((string) $this->status),
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'success' => 'success',
            'logout'  => 'secondary',
            'failed'  => 'warning',
            'blocked' => 'danger',
            default   => 'secondary',
        };
    }

    /** "Chrome on Windows", "Safari on iPhone" … good enough to recognise a device. */
    public function getDeviceAttribute(): string
    {
        $ua = (string) $this->user_agent;
        if ($ua === '') {
            return 'Unknown device';
        }
        $browser = match (true) {
            str_contains($ua, 'Edg/')     => 'Edge',
            str_contains($ua, 'OPR/')     => 'Opera',
            str_contains($ua, 'Chrome/')  => 'Chrome',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Safari/')  => 'Safari',
            default                       => 'Browser',
        };
        $os = match (true) {
            str_contains($ua, 'iPhone')    => 'iPhone',
            str_contains($ua, 'iPad')      => 'iPad',
            str_contains($ua, 'Android')   => 'Android',
            str_contains($ua, 'Windows')   => 'Windows',
            str_contains($ua, 'Mac OS X')  => 'Mac',
            str_contains($ua, 'Linux')     => 'Linux',
            default                        => 'unknown OS',
        };
        return "$browser on $os";
    }
}
