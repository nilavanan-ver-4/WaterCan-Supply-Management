<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            [Setting::KEY_MAX_CANS_PER_CUSTOMER_PER_DAY, env('ORDER_MAX_CANS_PER_CUSTOMER_PER_DAY', 10), 'integer', 'Maximum cans a single customer can order per day.'],
            [Setting::KEY_GLOBAL_DAILY_ORDER_CAP, env('ORDER_GLOBAL_DAILY_CAP', 500), 'integer', 'Maximum orders the business accepts per day.'],
            [Setting::KEY_CUTOFF_TIME, env('ORDER_CUTOFF_TIME', '20:00'), 'string', 'Same-day orders after this time (HH:MM) are rejected.'],
            [Setting::KEY_MIN_ORDER_QTY, env('ORDER_MIN_QTY', 1), 'integer', 'Minimum total quantity per order.'],
            [Setting::KEY_DEFAULT_CAN_RATE, 40, 'float', 'Default price for a 20L can when customer has no custom rate.'],
            [Setting::KEY_DEPOSIT_PER_CAN, 150, 'float', 'Refundable deposit per can.'],
            [Setting::KEY_BUSINESS_NAME, 'Surya Water Can', 'string', 'Business display name.'],
            [Setting::KEY_BUSINESS_PHONE, '+919000000000', 'string', 'Business contact phone.'],
            [Setting::KEY_SUPPORT_PHONE, '+919000000000', 'string', 'Support phone shown in the apps.'],
        ];

        foreach ($defaults as [$key, $value, $type, $description]) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => (string) $value, 'type' => $type, 'description' => $description]
            );
        }
    }
}
