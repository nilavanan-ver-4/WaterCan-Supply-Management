<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\CustomerAddress;
use Illuminate\Http\Request;

class AddressController extends Controller
{
    /**
     * GET /api/v1/addresses — my addresses (customer).
     */
    public function index(Request $request)
    {
        $addresses = $request->user()->addresses()->where('is_active', true)
            ->orderByDesc('is_default')->orderBy('created_at')->get();

        return response()->json(['data' => $addresses->map(fn ($a) => $this->payload($a))]);
    }

    /**
     * POST /api/v1/addresses — add address with optional map pin.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:50'],
            'address_line' => ['required', 'string'],
            'area' => ['nullable', 'string', 'max:255'],
            'route' => ['nullable', 'string', 'max:255'],
            'pin_code' => ['nullable', 'string', 'max:20'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $user = $request->user();
        $isDefault = $validated['is_default'] ?? false;

        // First address is always the default.
        if ($user->addresses()->where('is_active', true)->count() === 0) {
            $isDefault = true;
        }

        if ($isDefault) {
            $user->addresses()->update(['is_default' => false]);
        }

        $address = $user->addresses()->create([
            'label' => $validated['label'] ?? 'Home',
            'address_line' => $validated['address_line'],
            'area' => $validated['area'] ?? null,
            'route' => $validated['route'] ?? null,
            'pin_code' => $validated['pin_code'] ?? null,
            'lat' => $validated['lat'] ?? null,
            'lng' => $validated['lng'] ?? null,
            'is_default' => $isDefault,
        ]);

        return response()->json(['data' => $this->payload($address)], 201);
    }

    public function update(Request $request, CustomerAddress $address)
    {
        abort_if($address->user_id !== $request->user()->id, 403);

        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:50'],
            'address_line' => ['sometimes', 'string'],
            'area' => ['nullable', 'string', 'max:255'],
            'route' => ['nullable', 'string', 'max:255'],
            'pin_code' => ['nullable', 'string', 'max:20'],
            'lat' => ['nullable', 'numeric', 'between:-90,90'],
            'lng' => ['nullable', 'numeric', 'between:-180,180'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        if (! empty($validated['is_default'])) {
            $request->user()->addresses()->update(['is_default' => false]);
        }

        $address->update($validated);

        return response()->json(['data' => $this->payload($address)]);
    }

    public function destroy(Request $request, CustomerAddress $address)
    {
        abort_if($address->user_id !== $request->user()->id, 403);

        $address->update(['is_active' => false, 'is_default' => false]);

        // Promote another address to default if needed.
        $user = $request->user();
        if ($user->addresses()->where('is_active', true)->where('is_default', true)->count() === 0) {
            $next = $user->addresses()->where('is_active', true)->first();
            $next?->update(['is_default' => true]);
        }

        return response()->json(['message' => 'Address removed.']);
    }

    private function payload(CustomerAddress $a): array
    {
        return [
            'id' => $a->id,
            'label' => $a->label,
            'address_line' => $a->address_line,
            'area' => $a->area,
            'route' => $a->route,
            'pin_code' => $a->pin_code,
            'lat' => $a->lat !== null ? (float) $a->lat : null,
            'lng' => $a->lng !== null ? (float) $a->lng : null,
            'is_default' => (bool) $a->is_default,
            'full_address' => $a->fullAddress(),
        ];
    }
}
