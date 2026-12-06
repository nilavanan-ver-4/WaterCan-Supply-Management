<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use App\Services\FcmService;
use App\Services\OrderingRulesService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function __construct(
        private OrderingRulesService $rules,
        private FcmService $fcm,
    ) {
    }

    /**
     * POST /api/v1/orders — place order (customer).
     * Server enforces all ordering rules; the client cannot bypass them.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'address_id' => ['required', 'exists:customer_addresses,id'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:product,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'delivery_date' => ['required', 'date_format:Y-m-d'],
            'slot_id' => ['nullable', 'exists:delivery_slots,id'],
            'payment_mode' => ['nullable', 'string', 'in:cash,upi,Cash On Delivery,UPI'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $customer = $request->user();
        $address = $customer->addresses()->findOrFail($validated['address_id']);

        $items = collect($validated['items'])->map(fn ($i) => [
            'product_id' => (int) $i['product_id'],
            'quantity' => (int) $i['quantity'],
        ])->all();

        // Server-side enforcement of admin-configured limits.
        $errors = $this->rules->validateOrder($customer, $items, $validated['delivery_date'], $validated['slot_id'] ?? null);
        if (! empty($errors)) {
            return response()->json([
                'message' => 'Order cannot be placed. Please fix the following:',
                'errors' => $errors,
            ], 422);
        }

        $order = $this->createOrder($customer, $address, $items, $validated['delivery_date'], $validated['slot_id'] ?? null, $validated['payment_mode'] ?? 'cash', $validated['notes'] ?? null);

        return response()->json(['data' => $this->payload($order)], 201);
    }

    /**
     * GET /api/v1/orders — customer: own orders. Admin/staff: all orders with filters.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Order::with(['orderItems.product', 'customer', 'address', 'slot', 'deliveryStaff']);

        if ($user->isAdmin()) {
            if ($request->filled('date')) {
                $query->whereDate('delivery_date', $request->date);
            }
            if ($request->filled('area')) {
                $query->where('area', $request->area);
            }
            if ($request->filled('status')) {
                $query->where('status_message', $request->status);
            }
            if ($request->filled('staff_id')) {
                $query->where('delivery_staff_id', $request->staff_id);
            }
            if ($request->filled('search')) {
                $s = $request->search;
                $query->where(function ($q) use ($s) {
                    $q->where('tracking_no', 'like', "%{$s}%")
                        ->orWhere('fullname', 'like', "%{$s}%")
                        ->orWhere('phone', 'like', "%{$s}%");
                });
            }
        } elseif ($user->isStaff()) {
            $query->where('delivery_staff_id', $user->id);
            if ($request->filled('date')) {
                $query->whereDate('delivery_date', $request->date);
            }
            if ($request->filled('status')) {
                $query->where('status_message', $request->status);
            }
        } else {
            $query->where('user_id', $user->id);
            if ($request->filled('status')) {
                $query->where('status_message', $request->status);
            }
        }

        $orders = $query->orderByDesc('created_at')->paginate($request->integer('per_page', 20));

        return response()->json([
            'data' => $orders->getCollection()->map(fn ($o) => $this->payload($o)),
            'meta' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
            ],
        ]);
    }

    public function show(Request $request, Order $order)
    {
        $this->authorizeAccess($request->user(), $order);
        $order->load(['orderItems.product', 'customer', 'address', 'slot', 'deliveryStaff', 'payments', 'statusHistories', 'emptyReturns']);
        return response()->json(['data' => $this->payload($order, true)]);
    }

    /**
     * GET /api/v1/orders/{order}/tracking — timeline + live location + ETA.
     */
    public function tracking(Request $request, Order $order)
    {
        $this->authorizeAccess($request->user(), $order);
        $order->load(['orderItems.product', 'address', 'slot', 'deliveryStaff', 'statusHistories', 'locations']);

        $latestLocation = $order->locations->last();
        $timeline = $order->statusHistories->map(fn ($h) => [
            'from' => $h->from_status,
            'to' => $h->to_status,
            'note' => $h->note,
            'at' => $h->created_at,
        ])->all();

        // ETA: stored estimate, else slot end time on delivery date, else +45 min from Out-for-Delivery.
        $eta = $order->estimated_delivery_at;
        if (! $eta && $order->status_message === Order::STATUS_OUT_FOR_DELIVERY) {
            $eta = Carbon::now()->addMinutes(45);
        }

        return response()->json([
            'data' => [
                'order' => $this->payload($order),
                'timeline' => $timeline,
                'status' => $order->status_message,
                'eta' => $eta,
                'delivery_person' => $order->deliveryStaff ? [
                    'id' => $order->deliveryStaff->id,
                    'name' => $order->deliveryStaff->name,
                    'phone' => $order->deliveryStaff->phone,
                ] : null,
                'live_location' => $latestLocation ? [
                    'lat' => (float) $latestLocation->lat,
                    'lng' => (float) $latestLocation->lng,
                    'recorded_at' => $latestLocation->recorded_at,
                ] : null,
                'customer_location' => $order->address && $order->address->lat ? [
                    'lat' => (float) $order->address->lat,
                    'lng' => (float) $order->address->lng,
                ] : null,
            ],
        ]);
    }

    /**
     * POST /api/v1/orders/{order}/reorder — reorder same items on a new date/slot.
     */
    public function reorder(Request $request, Order $order)
    {
        $this->authorizeAccess($request->user(), $order);
        abort_if($request->user()->isStaff(), 403, 'Staff cannot reorder.');

        $validated = $request->validate([
            'address_id' => ['nullable', 'exists:customer_addresses,id'],
            'delivery_date' => ['required', 'date_format:Y-m-d'],
            'slot_id' => ['nullable', 'exists:delivery_slots,id'],
            'payment_mode' => ['nullable', 'string', 'in:cash,upi,Cash On Delivery,UPI'],
        ]);

        $customer = $request->user();
        $addressId = $validated['address_id'] ?? $order->customer_address_id;
        $address = $customer->addresses()->findOrFail($addressId);

        $items = $order->orderItems->map(fn ($i) => [
            'product_id' => (int) $i->product_id,
            'quantity' => (int) $i->quantity,
        ])->all();

        $errors = $this->rules->validateOrder($customer, $items, $validated['delivery_date'], $validated['slot_id'] ?? null);
        if (! empty($errors)) {
            return response()->json([
                'message' => 'Reorder cannot be placed. Please fix the following:',
                'errors' => $errors,
            ], 422);
        }

        $newOrder = $this->createOrder($customer, $address, $items, $validated['delivery_date'], $validated['slot_id'] ?? null, $validated['payment_mode'] ?? $order->payment_mode ?? 'cash', 'Reorder of ' . $order->tracking_no);

        return response()->json(['data' => $this->payload($newOrder)], 201);
    }

    /**
     * POST /api/v1/orders/{order}/cancel — customer cancels (before delivery).
     */
    public function cancel(Request $request, Order $order)
    {
        $this->authorizeAccess($request->user(), $order);

        if (in_array($order->status_message, [Order::STATUS_DELIVERED, Order::STATUS_CANCELLED], true)) {
            return response()->json(['message' => 'This order cannot be cancelled.'], 422);
        }

        if ($order->status_message === Order::STATUS_OUT_FOR_DELIVERY && ! $request->user()->isAdmin()) {
            return response()->json(['message' => 'Order is already out for delivery and cannot be cancelled. Please contact support.'], 422);
        }

        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $this->applyStatus($order, Order::STATUS_CANCELLED, $request->user()->id, $validated['reason'] ?? 'Cancelled by customer');
        $this->restoreStock($order);
        $this->adjustOutstandingOnCancel($order);

        $this->fcm->sendOrderStatus($order->user_id, $order->id, $order->tracking_no, Order::STATUS_CANCELLED);

        return response()->json(['data' => $this->payload($order), 'message' => 'Order cancelled.']);
    }

    // ------------------------------------------------------------------
    // Admin / staff operations
    // ------------------------------------------------------------------

    /**
     * PUT /api/v1/admin/orders/{order}/status
     */
    public function updateStatus(Request $request, Order $order)
    {
        $validated = $request->validate([
            'status' => ['required', 'string', 'in:' . implode(',', Order::STATUSES)],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $this->applyStatus($order, $validated['status'], $request->user()->id, $validated['note'] ?? null);

        // On delivery, empty-can balance increases (customer now holds empties).
        if ($validated['status'] === Order::STATUS_DELIVERED) {
            $customer = $order->customer;
            if ($customer && $customer->userDetail) {
                $customer->userDetail->increment('empty_can_balance', $order->total_cans);
            }
        }

        $this->fcm->sendOrderStatus($order->user_id, $order->id, $order->tracking_no, $validated['status']);

        $order->load(['orderItems.product', 'customer', 'address', 'slot', 'deliveryStaff']);
        return response()->json(['data' => $this->payload($order), 'message' => 'Order status updated.']);
    }

    /**
     * PUT /api/v1/admin/orders/{order}/assign
     */
    public function assign(Request $request, Order $order)
    {
        $validated = $request->validate([
            'staff_id' => ['required', 'exists:users,id'],
        ]);

        $staff = User::where('id', $validated['staff_id'])->where('role_as', User::ROLE_STAFF)->first();
        if (! $staff) {
            return response()->json(['message' => 'Selected user is not delivery staff.'], 422);
        }

        $order->update(['delivery_staff_id' => $staff->id]);
        $order->load(['orderItems.product', 'customer', 'address', 'slot', 'deliveryStaff']);

        return response()->json(['data' => $this->payload($order), 'message' => 'Order assigned to delivery staff.']);
    }

    /**
     * POST /api/v1/admin/orders/{order}/payments — record cash/UPI payment.
     */
    public function recordPayment(Request $request, Order $order)
    {
        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', 'string', 'in:cash,upi'],
            'reference' => ['nullable', 'string', 'max:255'],
        ]);

        $payment = $order->payments()->create([
            'amount' => $validated['amount'],
            'method' => $validated['method'],
            'reference' => $validated['reference'] ?? null,
            'recorded_by' => $request->user()->id,
            'paid_at' => now(),
        ]);

        $order->increment('amount_paid', $validated['amount']);
        $order->refresh();

        $due = $order->balanceDue();
        $order->update(['payment_status' => $due <= 0 ? 'paid' : 'partial']);

        // Reduce outstanding balance.
        $customer = $order->customer;
        if ($customer && $customer->userDetail) {
            $newOutstanding = max(0, (float) $customer->userDetail->outstanding_balance - (float) $validated['amount']);
            $customer->userDetail->update(['outstanding_balance' => $newOutstanding]);
        }

        return response()->json(['data' => $payment, 'order' => $this->payload($order)], 201);
    }

    /**
     * POST /api/v1/admin/orders/{order}/empty-returns — record empty-can return.
     */
    public function recordEmptyReturn(Request $request, Order $order)
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $return = $order->emptyReturns()->create([
            'customer_id' => $order->user_id,
            'quantity' => $validated['quantity'],
            'recorded_by' => $request->user()->id,
        ]);

        $order->increment('empty_cans_returned', $validated['quantity']);

        $customer = $order->customer;
        if ($customer && $customer->userDetail) {
            $newBalance = max(0, (int) $customer->userDetail->empty_can_balance - (int) $validated['quantity']);
            $customer->userDetail->update(['empty_can_balance' => $newBalance]);
        }

        return response()->json(['data' => $return], 201);
    }

    // ------------------------------------------------------------------
    // Internals
    // ------------------------------------------------------------------

    private function createOrder(User $customer, $address, array $items, string $deliveryDate, ?int $slotId, string $paymentMode, ?string $notes): Order
    {
        $customer->loadMissing('userDetail');
        $detail = $customer->userDetail;

        // Per-can rate: customer-specific rate wins, else default setting, else product price.
        $defaultRate = Setting::getValue(Setting::KEY_DEFAULT_CAN_RATE, null);
        $customerRate = $detail?->per_can_rate;

        $totalAmount = 0;
        $totalCans = 0;
        $orderItemsData = [];

        foreach ($items as $item) {
            $product = Product::findOrFail($item['product_id']);
            $price = (float) $product->selling_price;
            // Apply customer rate to 20L cans when set.
            if ($customerRate !== null && ($product->unit === '20L' || (float) ($product->capacity_litres ?? 0) === 20.0)) {
                $price = (float) $customerRate;
            } elseif ($customerRate === null && $defaultRate !== null && ($product->unit === '20L' || (float) ($product->capacity_litres ?? 0) === 20.0)) {
                $price = (float) $defaultRate;
            }

            $totalAmount += $price * $item['quantity'];
            $totalCans += $item['quantity'];

            $orderItemsData[] = [
                'product_id' => $product->id,
                'product_name' => $product->name,
                'unit' => $product->unit,
                'quantity' => $item['quantity'],
                'price' => $price,
            ];

            // Deduct stock.
            $product->decrement('quantity', $item['quantity']);
        }

        $order = Order::create([
            'user_id' => $customer->id,
            'customer_address_id' => $address->id,
            'tracking_no' => 'SWC-' . strtoupper(Str::random(10)),
            'fullname' => $customer->name,
            'email' => $customer->email ?? '',
            'phone' => $customer->phone ?? $detail?->phone ?? '',
            'pincode' => $address->pin_code ?? $detail?->pin_code ?? '',
            'address' => $address->fullAddress(),
            'status_message' => Order::STATUS_PLACED,
            'payment_mode' => $paymentMode,
            'delivery_date' => $deliveryDate,
            'slot_id' => $slotId,
            'area' => $address->area ?? $detail?->area,
            'route' => $address->route ?? $detail?->route,
            'total_cans' => $totalCans,
            'total_amount' => $totalAmount,
            'amount_paid' => 0,
            'payment_status' => 'unpaid',
            'per_can_rate_applied' => $customerRate !== null ? (float) $customerRate : ($defaultRate !== null ? (float) $defaultRate : null),
            'notes' => $notes,
        ]);

        foreach ($orderItemsData as $row) {
            $order->orderItems()->create($row);
        }

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'from_status' => null,
            'to_status' => Order::STATUS_PLACED,
            'changed_by' => $customer->id,
            'note' => 'Order placed',
        ]);

        // Outstanding balance increases by the order total.
        if ($detail) {
            $detail->increment('outstanding_balance', $totalAmount);
        }

        $order->load(['orderItems.product', 'customer', 'address', 'slot', 'deliveryStaff']);
        return $order;
    }

    private function applyStatus(Order $order, string $toStatus, ?int $changedBy, ?string $note): void
    {
        $from = $order->status_message;
        $order->update(['status_message' => $toStatus]);

        if ($toStatus === Order::STATUS_OUT_FOR_DELIVERY && ! $order->estimated_delivery_at) {
            $order->update(['estimated_delivery_at' => Carbon::now()->addMinutes(45)]);
        }
        if ($toStatus === Order::STATUS_DELIVERED) {
            $order->update(['delivered_at' => now()]);
        }
        if ($toStatus === Order::STATUS_CANCELLED && $note) {
            $order->update(['cancelled_reason' => $note]);
        }

        OrderStatusHistory::create([
            'order_id' => $order->id,
            'from_status' => $from,
            'to_status' => $toStatus,
            'changed_by' => $changedBy,
            'note' => $note,
        ]);
    }

    private function restoreStock(Order $order): void
    {
        foreach ($order->orderItems as $item) {
            $product = Product::find($item->product_id);
            $product?->increment('quantity', $item->quantity);
        }
    }

    private function adjustOutstandingOnCancel(Order $order): void
    {
        $customer = $order->customer;
        if (! $customer || ! $customer->userDetail) {
            return;
        }
        $remaining = max(0, (float) $order->total_amount - (float) $order->amount_paid - (float) $order->deposit_applied);
        $newOutstanding = max(0, (float) $customer->userDetail->outstanding_balance - $remaining);
        $customer->userDetail->update(['outstanding_balance' => $newOutstanding]);
    }

    private function authorizeAccess(User $user, Order $order): void
    {
        if ($user->isAdmin()) {
            return;
        }
        if ($user->isStaff()) {
            abort_if((int) $order->delivery_staff_id !== (int) $user->id, 403);
            return;
        }
        abort_if((int) $order->user_id !== (int) $user->id, 403);
    }

    private function payload(Order $o, bool $withDetails = false): array
    {
        $data = [
            'id' => $o->id,
            'tracking_no' => $o->tracking_no,
            'customer_id' => $o->user_id,
            'customer_name' => $o->customer?->name ?? $o->fullname,
            'customer_phone' => $o->phone,
            'address' => $o->address,
            'address_id' => $o->customer_address_id,
            'area' => $o->area,
            'route' => $o->route,
            'delivery_date' => $o->delivery_date?->format('Y-m-d'),
            'slot_id' => $o->slot_id,
            'slot' => $o->slot?->name,
            'status' => $o->status_message,
            'payment_mode' => $o->payment_mode,
            'payment_status' => $o->payment_status,
            'total_cans' => (int) $o->total_cans,
            'total_amount' => (float) $o->total_amount,
            'amount_paid' => (float) $o->amount_paid,
            'balance_due' => $o->balanceDue(),
            'empty_cans_returned' => (int) $o->empty_cans_returned,
            'delivery_staff_id' => $o->delivery_staff_id,
            'delivery_staff' => $o->deliveryStaff?->name,
            'estimated_delivery_at' => $o->estimated_delivery_at,
            'delivered_at' => $o->delivered_at,
            'cancelled_reason' => $o->cancelled_reason,
            'notes' => $o->notes,
            'created_at' => $o->created_at,
            'items' => $o->orderItems->map(fn ($i) => [
                'id' => $i->id,
                'product_id' => $i->product_id,
                'product_name' => $i->product_name ?? $i->product?->name,
                'unit' => $i->unit ?? $i->product?->unit,
                'quantity' => (int) $i->quantity,
                'price' => (float) $i->price,
                'line_total' => (float) $i->price * (int) $i->quantity,
            ])->all(),
        ];

        if ($withDetails) {
            $data['payments'] = $o->payments->map(fn ($p) => [
                'id' => $p->id,
                'amount' => (float) $p->amount,
                'method' => $p->method,
                'reference' => $p->reference,
                'paid_at' => $p->paid_at,
            ])->all();
            $data['timeline'] = $o->statusHistories->map(fn ($h) => [
                'from' => $h->from_status,
                'to' => $h->to_status,
                'note' => $h->note,
                'at' => $h->created_at,
            ])->all();
            $data['empty_returns'] = $o->emptyReturns->map(fn ($r) => [
                'id' => $r->id,
                'quantity' => (int) $r->quantity,
                'at' => $r->created_at,
            ])->all();
        }

        return $data;
    }
}
