<?php

namespace App\Services;

use App\Models\CustomerOverride;
use App\Models\DeliverySlot;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Carbon\Carbon;

/**
 * Server-side ordering rules enforcement.
 *
 * All limits live in the `settings` table (editable by the admin) with
 * per-customer overrides in `customer_overrides`. The public app calls
 * the same endpoints for live validation, but the API is the source of
 * truth — a tampered client cannot bypass these checks.
 */
class OrderingRulesService
{
    public function maxCansPerDayFor(User $customer): int
    {
        $override = CustomerOverride::where('user_id', $customer->id)->first();
        if ($override && $override->max_cans_per_day_override !== null) {
            return (int) $override->max_cans_per_day_override;
        }

        return (int) Setting::getValue(
            Setting::KEY_MAX_CANS_PER_CUSTOMER_PER_DAY,
            env('ORDER_MAX_CANS_PER_CUSTOMER_PER_DAY', 10)
        );
    }

    public function minOrderQtyFor(User $customer): int
    {
        $override = CustomerOverride::where('user_id', $customer->id)->first();
        if ($override && $override->min_order_qty_override !== null) {
            return (int) $override->min_order_qty_override;
        }

        return (int) Setting::getValue(
            Setting::KEY_MIN_ORDER_QTY,
            env('ORDER_MIN_QTY', 1)
        );
    }

    public function globalDailyCap(): int
    {
        return (int) Setting::getValue(
            Setting::KEY_GLOBAL_DAILY_ORDER_CAP,
            env('ORDER_GLOBAL_DAILY_CAP', 500)
        );
    }

    public function cutoffTime(): string
    {
        return (string) Setting::getValue(
            Setting::KEY_CUTOFF_TIME,
            env('ORDER_CUTOFF_TIME', '20:00')
        );
    }

    /**
     * Validate a prospective order. Returns a list of errors (empty = valid).
     * Each error: ['code' => string, 'message' => string, 'field' => string|null]
     *
     * @param  array<int, array{product_id:int, quantity:int}>  $items
     */
    public function validateOrder(User $customer, array $items, string $deliveryDate, ?int $slotId): array
    {
        $errors = [];

        // Blocked customers cannot order.
        if ($customer->isBlocked()) {
            $errors[] = [
                'code' => 'customer_blocked',
                'message' => 'Your account is blocked. Please contact Surya Water Can support.',
                'field' => null,
            ];
            return $errors;
        }

        $totalQty = array_sum(array_column($items, 'quantity'));

        // Minimum order quantity.
        $minQty = $this->minOrderQtyFor($customer);
        if ($totalQty < $minQty) {
            $errors[] = [
                'code' => 'min_order_qty',
                'message' => "Minimum order quantity is {$minQty}. You selected {$totalQty}.",
                'field' => 'items',
            ];
        }

        // Delivery date must be today or in the future.
        $date = Carbon::parse($deliveryDate)->startOfDay();
        $today = Carbon::today();
        if ($date->lt($today)) {
            $errors[] = [
                'code' => 'past_date',
                'message' => 'Delivery date cannot be in the past.',
                'field' => 'delivery_date',
            ];
        }

        // Cut-off: same-day orders after cutoff time are rejected.
        if ($date->equalTo($today)) {
            $cutoff = Carbon::parse($this->cutoffTime());
            if (Carbon::now()->gt($cutoff)) {
                $errors[] = [
                    'code' => 'cutoff_passed',
                    'message' => "Same-day delivery cutoff is {$this->cutoffTime()}. Please choose tomorrow or a later date.",
                    'field' => 'delivery_date',
                ];
            }
        }

        // Per-customer daily cap (cans = total quantity across today's orders for the delivery date).
        $maxPerDay = $this->maxCansPerDayFor($customer);
        $alreadyOrdered = (int) Order::where('user_id', $customer->id)
            ->whereDate('delivery_date', $deliveryDate)
            ->whereNotIn('status_message', [Order::STATUS_CANCELLED])
            ->sum('total_cans');
        if ($alreadyOrdered + $totalQty > $maxPerDay) {
            $remaining = max(0, $maxPerDay - $alreadyOrdered);
            $errors[] = [
                'code' => 'max_cans_per_day',
                'message' => "Daily limit reached. You can order up to {$maxPerDay} cans per day; you already have {$alreadyOrdered} for this date. You can add {$remaining} more.",
                'field' => 'items',
            ];
        }

        // Global daily order cap (count of orders for the delivery date).
        $cap = $this->globalDailyCap();
        $ordersToday = (int) Order::whereDate('delivery_date', $deliveryDate)
            ->whereNotIn('status_message', [Order::STATUS_CANCELLED])
            ->count();
        if ($ordersToday >= $cap) {
            $errors[] = [
                'code' => 'global_daily_cap',
                'message' => 'We have reached today\'s delivery capacity. Please choose another date.',
                'field' => 'delivery_date',
            ];
        }

        // Slot capacity.
        if ($slotId) {
            $slot = DeliverySlot::find($slotId);
            if (! $slot || ! $slot->is_active) {
                $errors[] = [
                    'code' => 'invalid_slot',
                    'message' => 'The selected delivery slot is not available.',
                    'field' => 'slot_id',
                ];
            } else {
                $booked = $slot->bookedCountForDate($deliveryDate);
                if ($booked >= $slot->capacity) {
                    $errors[] = [
                        'code' => 'slot_full',
                        'message' => "The '{$slot->name}' slot is fully booked for this date. Please choose another slot.",
                        'field' => 'slot_id',
                    ];
                }
            }
        }

        // Stock check.
        foreach ($items as $item) {
            $product = Product::find($item['product_id']);
            if (! $product || ! $product->isVisible()) {
                $errors[] = [
                    'code' => 'product_unavailable',
                    'message' => 'One of the selected products is no longer available.',
                    'field' => 'items',
                ];
                break;
            }
            if ((int) $product->quantity < (int) $item['quantity']) {
                $errors[] = [
                    'code' => 'insufficient_stock',
                    'message' => "Only {$product->quantity} units of '{$product->name}' are in stock.",
                    'field' => 'items',
                ];
                break;
            }
        }

        return $errors;
    }

    /**
     * Effective limits for live validation in the public app.
     */
    public function limitsFor(User $customer, string $deliveryDate): array
    {
        $alreadyOrdered = (int) Order::where('user_id', $customer->id)
            ->whereDate('delivery_date', $deliveryDate)
            ->whereNotIn('status_message', [Order::STATUS_CANCELLED])
            ->sum('total_cans');
        $maxPerDay = $this->maxCansPerDayFor($customer);
        $ordersToday = (int) Order::whereDate('delivery_date', $deliveryDate)
            ->whereNotIn('status_message', [Order::STATUS_CANCELLED])
            ->count();

        return [
            'max_cans_per_day' => $maxPerDay,
            'already_ordered_cans' => $alreadyOrdered,
            'remaining_cans' => max(0, $maxPerDay - $alreadyOrdered),
            'min_order_qty' => $this->minOrderQtyFor($customer),
            'global_daily_cap' => $this->globalDailyCap(),
            'global_orders_today' => $ordersToday,
            'global_remaining' => max(0, $this->globalDailyCap() - $ordersToday),
            'cutoff_time' => $this->cutoffTime(),
            'is_blocked' => $customer->isBlocked(),
        ];
    }
}
