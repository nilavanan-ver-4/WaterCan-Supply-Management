<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CustomerOverride;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class CustomerController extends Controller
{
    /**
     * GET /api/v1/admin/customers — list customers (admin).
     */
    public function index(Request $request)
    {
        $query = User::where('role_as', User::ROLE_CUSTOMER)->with('userDetail');

        if ($request->filled('search')) {
            $s = $request->search;
            $query->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")
                    ->orWhere('phone', 'like', "%{$s}%")
                    ->orWhere('email', 'like', "%{$s}%");
            });
        }
        if ($request->filled('area')) {
            $query->whereHas('userDetail', fn ($q) => $q->where('area', $request->area));
        }
        if ($request->filled('route')) {
            $query->whereHas('userDetail', fn ($q) => $q->where('route', $request->route));
        }
        if ($request->filled('blocked') !== null && $request->blocked !== '') {
            $blocked = filter_var($request->blocked, FILTER_VALIDATE_BOOLEAN);
            $query->whereHas('userDetail', fn ($q) => $q->where('is_blocked', $blocked));
        }

        $users = $query->orderByDesc('created_at')->paginate($request->integer('per_page', 20));

        return response()->json([
            'data' => $users->getCollection()->map(fn ($u) => $this->payload($u)),
            'meta' => [
                'current_page' => $users->currentPage(),
                'last_page' => $users->lastPage(),
                'per_page' => $users->perPage(),
                'total' => $users->total(),
            ],
        ]);
    }

    /**
     * POST /api/v1/admin/customers — add customer (admin).
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^\+?[0-9]{10,15}$/', 'unique:users,phone'],
            'email' => ['nullable', 'email', 'unique:users,email'],
            'address' => ['nullable', 'string'],
            'pin_code' => ['nullable', 'string', 'max:20'],
            'area' => ['nullable', 'string', 'max:255'],
            'route' => ['nullable', 'string', 'max:255'],
            'per_can_rate' => ['nullable', 'numeric', 'min:0'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'empty_can_balance' => ['nullable', 'integer', 'min:0'],
            'outstanding_balance' => ['nullable', 'numeric', 'min:0'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'phone' => $validated['phone'],
            'email' => $validated['email'] ?? null,
            'password' => Hash::make('surya1234'),
            'role_as' => User::ROLE_CUSTOMER,
        ]);

        $user->userDetail()->create([
            'user_id' => $user->id,
            'phone' => $validated['phone'],
            'pin_code' => $validated['pin_code'] ?? '',
            'address' => $validated['address'] ?? '',
            'area' => $validated['area'] ?? null,
            'route' => $validated['route'] ?? null,
            'per_can_rate' => $validated['per_can_rate'] ?? null,
            'deposit_amount' => $validated['deposit_amount'] ?? 0,
            'empty_can_balance' => $validated['empty_can_balance'] ?? 0,
            'outstanding_balance' => $validated['outstanding_balance'] ?? 0,
        ]);

        if (! empty($validated['address'])) {
            $user->addresses()->create([
                'label' => 'Home',
                'address_line' => $validated['address'],
                'area' => $validated['area'] ?? null,
                'route' => $validated['route'] ?? null,
                'pin_code' => $validated['pin_code'] ?? null,
                'lat' => $validated['lat'] ?? null,
                'lng' => $validated['lng'] ?? null,
                'is_default' => true,
            ]);
        }

        $user->load('userDetail');

        return response()->json(['data' => $this->payload($user)], 201);
    }

    public function show(User $customer)
    {
        $customer->load('userDetail', 'addresses');
        return response()->json(['data' => $this->payload($customer, true)]);
    }

    /**
     * PUT /api/v1/admin/customers/{customer} — edit customer (admin).
     */
    public function update(Request $request, User $customer)
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['sometimes', 'string', 'regex:/^\+?[0-9]{10,15}$/', 'unique:users,phone,' . $customer->id],
            'email' => ['nullable', 'email', 'unique:users,email,' . $customer->id],
            'address' => ['nullable', 'string'],
            'pin_code' => ['nullable', 'string', 'max:20'],
            'area' => ['nullable', 'string', 'max:255'],
            'route' => ['nullable', 'string', 'max:255'],
            'per_can_rate' => ['nullable', 'numeric', 'min:0'],
            'deposit_amount' => ['nullable', 'numeric', 'min:0'],
            'empty_can_balance' => ['nullable', 'integer', 'min:0'],
            'outstanding_balance' => ['nullable', 'numeric', 'min:0'],
            'is_blocked' => ['sometimes', 'boolean'],
            'blocked_reason' => ['nullable', 'string', 'max:255'],
        ]);

        $customer->update(collect($validated)->only(['name', 'phone', 'email'])->all());

        $detail = $customer->userDetail;
        if (! $detail) {
            $detail = $customer->userDetail()->create([
                'user_id' => $customer->id,
                'phone' => $customer->phone ?? '',
                'pin_code' => '',
                'address' => '',
            ]);
        }

        $detail->update(collect($validated)->only([
            'phone', 'address', 'pin_code', 'area', 'route',
            'per_can_rate', 'deposit_amount', 'empty_can_balance',
            'outstanding_balance', 'is_blocked', 'blocked_reason',
        ])->all());

        $customer->load('userDetail');

        return response()->json(['data' => $this->payload($customer)]);
    }

    public function block(Request $request, User $customer)
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:255'],
        ]);

        $customer->userDetail?->update([
            'is_blocked' => true,
            'blocked_reason' => $validated['reason'] ?? 'Blocked by admin',
        ]);

        $customer->load('userDetail');
        return response()->json(['data' => $this->payload($customer), 'message' => 'Customer blocked.']);
    }

    public function unblock(User $customer)
    {
        $customer->userDetail?->update([
            'is_blocked' => false,
            'blocked_reason' => null,
        ]);

        $customer->load('userDetail');
        return response()->json(['data' => $this->payload($customer), 'message' => 'Customer unblocked.']);
    }

    /**
     * PUT /api/v1/admin/customers/{customer}/override — per-customer ordering overrides.
     */
    public function updateOverride(Request $request, User $customer)
    {
        $validated = $request->validate([
            'max_cans_per_day_override' => ['nullable', 'integer', 'min:0'],
            'min_order_qty_override' => ['nullable', 'integer', 'min:0'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $override = CustomerOverride::updateOrCreate(
            ['user_id' => $customer->id],
            $validated
        );

        return response()->json(['data' => $override]);
    }

    private function payload(User $u, bool $withAddresses = false): array
    {
        $d = $u->userDetail;
        $data = [
            'id' => $u->id,
            'name' => $u->name,
            'email' => $u->email,
            'phone' => $u->phone ?? $d?->phone,
            'address' => $d?->address,
            'pin_code' => $d?->pin_code,
            'area' => $d?->area,
            'route' => $d?->route,
            'per_can_rate' => $d?->per_can_rate !== null ? (float) $d->per_can_rate : null,
            'deposit_amount' => (float) ($d?->deposit_amount ?? 0),
            'empty_can_balance' => (int) ($d?->empty_can_balance ?? 0),
            'outstanding_balance' => (float) ($d?->outstanding_balance ?? 0),
            'is_blocked' => (bool) ($d?->is_blocked ?? false),
            'blocked_reason' => $d?->blocked_reason,
            'created_at' => $u->created_at,
        ];

        if ($withAddresses) {
            $data['addresses'] = $u->addresses->map(fn ($a) => [
                'id' => $a->id,
                'label' => $a->label,
                'address_line' => $a->address_line,
                'area' => $a->area,
                'route' => $a->route,
                'pin_code' => $a->pin_code,
                'lat' => $a->lat !== null ? (float) $a->lat : null,
                'lng' => $a->lng !== null ? (float) $a->lng : null,
                'is_default' => (bool) $a->is_default,
            ])->all();
            $data['override'] = CustomerOverride::where('user_id', $u->id)->first();
        }

        return $data;
    }
}
