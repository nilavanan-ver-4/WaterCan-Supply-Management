<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Order extends Model
{
    use HasFactory;

    protected $table = 'orders';

    public const STATUS_PLACED = 'Placed';
    public const STATUS_CONFIRMED = 'Confirmed';
    public const STATUS_OUT_FOR_DELIVERY = 'Out for Delivery';
    public const STATUS_DELIVERED = 'Delivered';
    public const STATUS_CANCELLED = 'Cancelled';

    public const STATUSES = [
        self::STATUS_PLACED,
        self::STATUS_CONFIRMED,
        self::STATUS_OUT_FOR_DELIVERY,
        self::STATUS_DELIVERED,
        self::STATUS_CANCELLED,
    ];

    protected $fillable = [
        'user_id',
        'tracking_no',
        'fullname',
        'email',
        'phone',
        'pincode',
        'address',
        'status_message',
        'payment_mode',
        'payment_id',
        // Surya Water Can extensions (added via migration):
        'customer_address_id',
        'delivery_date',
        'slot_id',
        'delivery_staff_id',
        'area',
        'route',
        'total_cans',
        'total_amount',
        'amount_paid',
        'payment_status',
        'empty_cans_returned',
        'deposit_applied',
        'per_can_rate_applied',
        'cancelled_reason',
        'estimated_delivery_at',
        'delivered_at',
        'notes',
    ];

    protected $casts = [
        'delivery_date' => 'date:Y-m-d',
        'total_amount' => 'decimal:2',
        'amount_paid' => 'decimal:2',
        'deposit_applied' => 'decimal:2',
        'per_can_rate_applied' => 'decimal:2',
        'estimated_delivery_at' => 'datetime',
        'delivered_at' => 'datetime',
        'total_cans' => 'integer',
        'empty_cans_returned' => 'integer',
    ];

    /**
     * Get all of the items for the Order
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(Orderitem::class, 'order_id', 'id');
    }

    public function customer()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function address()
    {
        return $this->belongsTo(CustomerAddress::class, 'customer_address_id', 'id');
    }

    public function slot()
    {
        return $this->belongsTo(DeliverySlot::class, 'slot_id', 'id');
    }

    public function deliveryStaff()
    {
        return $this->belongsTo(User::class, 'delivery_staff_id', 'id');
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'order_id', 'id');
    }

    public function statusHistories()
    {
        return $this->hasMany(OrderStatusHistory::class, 'order_id', 'id')->orderBy('created_at');
    }

    public function locations()
    {
        return $this->hasMany(DeliveryLocation::class, 'order_id', 'id')->orderBy('recorded_at');
    }

    public function emptyReturns()
    {
        return $this->hasMany(EmptyCanReturn::class, 'order_id', 'id');
    }

    public function balanceDue(): float
    {
        return max(0, (float) $this->total_amount - (float) $this->amount_paid - (float) $this->deposit_applied);
    }
}
