<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    use HasFactory;

    protected $fillable = [
        'key',
        'value',
        'type',
        'description',
    ];

    public const KEY_MAX_CANS_PER_CUSTOMER_PER_DAY = 'max_cans_per_customer_per_day';
    public const KEY_GLOBAL_DAILY_ORDER_CAP = 'global_daily_order_cap';
    public const KEY_CUTOFF_TIME = 'cutoff_time';
    public const KEY_MIN_ORDER_QTY = 'min_order_qty';
    public const KEY_DEFAULT_CAN_RATE = 'default_can_rate';
    public const KEY_DEPOSIT_PER_CAN = 'deposit_per_can';
    public const KEY_BUSINESS_NAME = 'business_name';
    public const KEY_BUSINESS_PHONE = 'business_phone';
    public const KEY_SUPPORT_PHONE = 'support_phone';

    /**
     * Public keys exposed to the customer app for live validation.
     * Secrets are never exposed.
     */
    public const PUBLIC_KEYS = [
        self::KEY_MAX_CANS_PER_CUSTOMER_PER_DAY,
        self::KEY_GLOBAL_DAILY_ORDER_CAP,
        self::KEY_CUTOFF_TIME,
        self::KEY_MIN_ORDER_QTY,
        self::KEY_DEFAULT_CAN_RATE,
        self::KEY_BUSINESS_NAME,
        self::KEY_BUSINESS_PHONE,
        self::KEY_SUPPORT_PHONE,
    ];

    public static function getValue(string $key, $default = null)
    {
        $setting = static::where('key', $key)->first();
        if (! $setting) {
            return $default;
        }
        return match ($setting->type) {
            'integer' => (int) $setting->value,
            'float' => (float) $setting->value,
            'boolean' => filter_var($setting->value, FILTER_VALIDATE_BOOLEAN),
            default => $setting->value,
        };
    }

    public static function setValue(string $key, $value, string $type = 'string', ?string $description = null): static
    {
        return static::updateOrCreate(
            ['key' => $key],
            ['value' => (string) $value, 'type' => $type, 'description' => $description]
        );
    }

    public static function publicSettings(): array
    {
        $result = [];
        foreach (self::PUBLIC_KEYS as $key) {
            $result[$key] = self::getValue($key);
        }
        return $result;
    }
}
