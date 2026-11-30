<?php

namespace App\Models;

use Laravel\Sanctum\HasApiTokens;
use App\Models\Pictures\ImageModel;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Notifications\Notifiable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Spatie\Permission\PermissionRegistrar;
use Laravel\Cashier\Billable;



class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasRoles, Notifiable, Billable;

    /**
     * Roles & permissions always live on the "web" guard, even when the user is
     * signed in through the separate "admin" guard.
     */
    protected $guard_name = 'web';

    /**
     * The attributes that are mass assignable.
     *
     * @var string[]
     */

    protected $fillable = [
        'name', 'email', 'password', 'role', 'phone', 'avatar', 'google_id', 'is_active', 'last_login_at', 'last_login_ip',
        'email_verified_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_login_at'     => 'datetime',
    ];

    /** Spatie roles that are NOT staff (customers may carry one of these). */
    public const CUSTOMER_ROLES = ['Customer', 'customer', 'user', 'User'];


    /**
     * Staff = anyone allowed into the admin area: users with any Spatie role
     * other than a customer role, or the legacy role column set to "admin".
     */
    public function isStaff(): bool
    {
        if (strtolower((string) $this->role) === 'admin') {
            return true;
        }
        return $this->roles->pluck('name')->diff(self::CUSTOMER_ROLES)->isNotEmpty();
    }

    /** "Admin" or "Customer" — shown wherever we need to say who is signed in. */
    public function getAccountTypeAttribute(): string
    {
        return $this->isStaff() ? 'Admin' : 'Customer';
    }

    public function loginActivities(): HasMany
    {
        return $this->hasMany(LoginActivity::class)->latest('id');
    }

    public function isAdmin()
    {
        return $this->isStaff();
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('Super Admin');
    }

    public function getAvatarUrlAttribute(): ?string
    {
        if (!$this->avatar || $this->avatar === 'unnamed.png') {
            return null;
        }
        return \App\Support\Uploads::url($this->avatar);
    }

    public function getInitialsAttribute(): string
    {
        return collect(preg_split('/\s+/', trim((string) $this->name)))
            ->filter()->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->take(2)->implode('') ?: 'U';
    }

    public function scopeCustomers($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('role')->orWhere('role', '!=', 'admin');
        })->whereDoesntHave('roles', function ($r) {
            $r->whereNotIn('name', self::CUSTOMER_ROLES);
        });
    }

    public function scopeStaff($query)
    {
        return $query->where(function ($q) {
            $q->where('role', 'admin')->orWhereHas('roles', function ($r) {
                $r->whereNotIn('name', self::CUSTOMER_ROLES);
            });
        });
    }

    public function sendPasswordResetNotification($token)
    {
        $this->notify(new \App\Notifications\ResetPasswordNotification($token, $this->isStaff()));
    }

    public function isUser()
    {
        return $this->role === 'user';
    }

    public function staffPicture(): HasOne
    {
        return $this->hasOne(ImageModel::class,'user_id');
    }

    /**
     * Get the user associated with the User
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasOne
     */
    public function staffemploymentDetails(): HasOne
    {
        return $this->hasOne(staffemploymentDetailsModel::class,'staff_');
    }




    public function roles_all(): BelongsToMany
    {
        return $this->morphToMany(
            config('permission.models.role'),
            'model',
            config('permission.table_names.model_has_roles'),
            config('permission.column_names.model_morph_key'),
            PermissionRegistrar::$pivotRole
        );
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    public function wishlistItems()
    {
        return $this->hasMany(WishlistItem::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function billingAddress()
    {
        return $this->hasOne(BillingAddress::class);
    }

    public function client()
    {
        return $this->hasOne(Client::class);
    }

 public function bio()
    {
        return $this->hasOne(BioModel::class, 'user_id');
    }
}
