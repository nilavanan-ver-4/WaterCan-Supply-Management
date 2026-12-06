<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DeliveryLocation;
use App\Models\Order;
use Illuminate\Http\Request;

class DeliveryController extends Controller
{
    /**
     * GET /api/v1/delivery/orders — orders assigned to me (staff).
     */
    public function myOrders(Request $request)
    {
        $query = Order::with(['orderItems.product', 'customer', 'address', 'slot'])
            ->where('delivery_staff_id', $request->user()->id);

        if ($request->filled('date')) {
            $query->whereDate('delivery_date', $request->date);
        }
        if ($request->filled('status')) {
            $query->where('status_message', $request->status);
        }

        $orders = $query->orderBy('delivery_date')->orderBy('created_at')->paginate($request->integer('per_page', 20));

        return response()->json([
            'data' => $orders->getCollection()->map(fn ($o) => [
                'id' => $o->id,
                'tracking_no' => $o->tracking_no,
                'customer_name' => $o->customer?->name ?? $o->fullname,
                'customer_phone' => $o->phone,
                'address' => $o->address,
                'area' => $o->area,
                'delivery_date' => $o->delivery_date?->format('Y-m-d'),
                'slot' => $o->slot?->name,
                'status' => $o->status_message,
                'total_cans' => (int) $o->total_cans,
                'total_amount' => (float) $o->total_amount,
                'amount_paid' => (float) $o->amount_paid,
                'balance_due' => $o->balanceDue(),
                'items' => $o->orderItems->map(fn ($i) => [
                    'product_name' => $i->product_name ?? $i->product?->name,
                    'quantity' => (int) $i->quantity,
                    'price' => (float) $i->price,
                ])->all(),
            ]),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    /**
     * POST /api/v1/delivery/orders/{order}/location — push live location.
     * The public app polls GET /orders/{id}/tracking to read the latest point.
     */
    public function updateLocation(Request $request, Order $order)
    {
        abort_if((int) $order->delivery_staff_id !== (int) $request->user()->id, 403);

        $validated = $request->validate([
            'lat' => ['required', 'numeric', 'between:-90,90'],
            'lng' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $location = DeliveryLocation::create([
            'order_id' => $order->id,
            'staff_id' => $request->user()->id,
            'lat' => $validated['lat'],
            'lng' => $validated['lng'],
            'recorded_at' => now(),
        ]);

        return response()->json(['data' => $location], 201);
    }
}
