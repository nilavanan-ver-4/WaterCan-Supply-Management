<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserDetail extends Model
{
    use HasFactory;

    protected $table = 'user_details';

    protected $fillable = [
        'user_id',
        'phone',
        'pin_code',
        'address',
        // Surya Water Can extensions (added via migration, not the imported SQL):
        'area',
        'route',
        'per_can_rate',
        'deposit_amount',
        'empty_can_balance',
        'outstanding_balance',
        'is_blocked',
        'blocked_reason',
    ];

    protected $casts = [
        'per_can_rate' => 'decimal:2',
        'deposit_amount' => 'decimal:2',
        'outstanding_balance' => 'decimal:2',
        'empty_can_balance' => 'integer',
        'is_blocked' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function override()
    {
        return $this->hasOne(CustomerOverride::class, 'user_id', 'user_id');
    }
}
