<?php

namespace Database\Seeders;

use App\Models\DeliverySlot;
use Illuminate\Database\Seeder;

class SlotSeeder extends Seeder
{
    public function run(): void
    {
        $slots = [
            ['name' => 'Morning (7 AM - 11 AM)', 'start_time' => '07:00', 'end_time' => '11:00', 'capacity' => 100, 'sort_order' => 1],
            ['name' => 'Afternoon (12 PM - 4 PM)', 'start_time' => '12:00', 'end_time' => '16:00', 'capacity' => 100, 'sort_order' => 2],
            ['name' => 'Evening (5 PM - 9 PM)', 'start_time' => '17:00', 'end_time' => '21:00', 'capacity' => 80, 'sort_order' => 3],
        ];

        foreach ($slots as $slot) {
            DeliverySlot::updateOrCreate(
                ['name' => $slot['name']],
                array_merge($slot, ['is_active' => true])
            );
        }
    }
}
