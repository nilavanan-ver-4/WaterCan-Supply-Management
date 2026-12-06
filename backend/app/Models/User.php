<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Models\UserDetail;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    public const ROLE_CUSTOMER = 0;
    public const ROLE_ADMIN = 1;
    public const ROLE_STAFF = 2;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role_as',
    ];

    public function userDetail()
    {
        return $this->hasOne(UserDetail::class, 'user_id', 'id');
    }

    public function addresses()
    {
        return $this->hasMany(CustomerAddress::class, 'user_id', 'id');
    }

    public function orders()
    {
        return $this->hasMany(Order::class, 'user_id', 'id');
    }

    public function deviceTokens()
    {
        return $this->hasMany(DeviceToken::class, 'user_id', 'id');
    }

    public function isAdmin(): bool
    {
        return (int) $this->role_as === self::ROLE_ADMIN;
    }

    public function isStaff(): bool
    {
        return (int) $this->role_as === self::ROLE_STAFF;
    }

    public function isCustomer(): bool
    {
        return (int) $this->role_as === self::ROLE_CUSTOMER;
    }

    public function isBlocked(): bool
    {
        return (bool) ($this->userDetail?->is_blocked ?? false);
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'role_as' => 'integer',
    ];
}
