<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\DeliverySlot;
use App\Models\Setting;
use App\Services\OrderingRulesService;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    /**
     * GET /api/v1/settings — public subset for live validation in the customer app.
     */
    public function publicSettings()
    {
        return response()->json(['data' => Setting::publicSettings()]);
    }

    /**
     * GET /api/v1/slots?date=YYYY-MM-DD — slot availability for a date.
     */
    public function slots(Request $request)
    {
        $date = $request->query('date', now()->format('Y-m-d'));

        $slots = DeliverySlot::where('is_active', true)->orderBy('sort_order')->get()
            ->map(fn ($s) => $s->availabilityForDate($date));

        return response()->json(['data' => $slots, 'date' => $date]);
    }

    /**
     * GET /api/v1/orders/limits?date=YYYY-MM-DD — my effective limits (customer).
     */
    public function myLimits(Request $request, OrderingRulesService $rules)
    {
        $date = $request->query('date', now()->format('Y-m-d'));
        return response()->json(['data' => $rules->limitsFor($request->user(), $date)]);
    }

    // ------------------------------------------------------------------
    // Admin
    // ------------------------------------------------------------------

    public function adminIndex()
    {
        $settings = Setting::orderBy('key')->get()->map(fn ($s) => [
            'key' => $s->key,
            'value' => $s->value,
            'type' => $s->type,
            'description' => $s->description,
        ]);

        return response()->json(['data' => $settings]);
    }

    public function adminUpdate(Request $request)
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*' => ['required'],
        ]);

        $allowed = [
            Setting::KEY_MAX_CANS_PER_CUSTOMER_PER_DAY => 'integer',
            Setting::KEY_GLOBAL_DAILY_ORDER_CAP => 'integer',
            Setting::KEY_CUTOFF_TIME => 'string',
            Setting::KEY_MIN_ORDER_QTY => 'integer',
            Setting::KEY_DEFAULT_CAN_RATE => 'float',
            Setting::KEY_DEPOSIT_PER_CAN => 'float',
            Setting::KEY_BUSINESS_NAME => 'string',
            Setting::KEY_BUSINESS_PHONE => 'string',
            Setting::KEY_SUPPORT_PHONE => 'string',
        ];

        foreach ($validated['settings'] as $key => $value) {
            if (! isset($allowed[$key])) {
                continue;
            }
            $type = $allowed[$key];

            if ($type === 'integer' && (! is_numeric($value) || (int) $value < 0)) {
                return response()->json(['message' => "Setting '{$key}' must be a non-negative integer."], 422);
            }
            if ($type === 'float' && (! is_numeric($value) || (float) $value < 0)) {
                return response()->json(['message' => "Setting '{$key}' must be a non-negative number."], 422);
            }
            if ($key === Setting::KEY_CUTOFF_TIME && ! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', (string) $value)) {
                return response()->json(['message' => 'Cutoff time must be in HH:MM format (24h).'], 422);
            }

            Setting::setValue($key, $value, $type);
        }

        return response()->json([
            'message' => 'Settings updated successfully.',
            'data' => Setting::publicSettings(),
        ]);
    }

    public function adminSlots()
    {
        $slots = DeliverySlot::orderBy('sort_order')->get()->map(fn ($s) => $this->slotPayload($s));
        return response()->json(['data' => $slots]);
    }

    public function storeSlot(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'start_time' => ['required', 'date_format:H:i'],
            'end_time' => ['required', 'date_format:H:i', 'after:start_time'],
            'capacity' => ['required', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ]);

        $slot = DeliverySlot::create($validated);
        return response()->json(['data' => $this->slotPayload($slot)], 201);
    }

    public function updateSlot(Request $request, DeliverySlot $slot)
    {
        $validated = $request->validate([
            'name' => ['sometimes', 'string', 'max:100'],
            'start_time' => ['sometimes', 'date_format:H:i'],
            'end_time' => ['sometimes', 'date_format:H:i'],
            'capacity' => ['sometimes', 'integer', 'min:1'],
            'is_active' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ]);

        $slot->update($validated);
        return response()->json(['data' => $this->slotPayload($slot)]);
    }

    public function destroySlot(DeliverySlot $slot)
    {
        $slot->delete();
        return response()->json(['message' => 'Slot deleted successfully.']);
    }

    private function slotPayload(DeliverySlot $s): array
    {
        return [
            'id' => $s->id,
            'name' => $s->name,
            'start_time' => $s->start_time,
            'end_time' => $s->end_time,
            'capacity' => $s->capacity,
            'is_active' => (bool) $s->is_active,
            'sort_order' => $s->sort_order,
        ];
    }
}
