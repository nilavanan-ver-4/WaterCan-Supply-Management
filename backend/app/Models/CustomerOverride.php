<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CustomerOverride extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'max_cans_per_day_override',
        'min_order_qty_override',
        'note',
    ];

    protected $casts = [
        'max_cans_per_day_override' => 'integer',
        'min_order_qty_override' => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }
}
