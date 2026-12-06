<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliverySlot extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'start_time',
        'end_time',
        'capacity',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'capacity' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function orders()
    {
        return $this->hasMany(Order::class, 'slot_id', 'id');
    }

    public function bookedCountForDate(string $date): int
    {
        return $this->orders()
            ->whereDate('delivery_date', $date)
            ->whereNotIn('status_message', [Order::STATUS_CANCELLED])
            ->count();
    }

    public function availabilityForDate(string $date): array
    {
        $booked = $this->bookedCountForDate($date);
        $remaining = max(0, $this->capacity - $booked);
        return [
            'id' => $this->id,
            'name' => $this->name,
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'capacity' => $this->capacity,
            'booked' => $booked,
            'remaining' => $remaining,
            'is_full' => $remaining <= 0,
            'is_active' => (bool) $this->is_active,
        ];
    }
}
