<?php

namespace Tests\Feature;

use App\Models\DeliverySlot;
use App\Models\Order;
use App\Models\Product;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderingRulesTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private Product $product;
    private DeliverySlot $slot;

    protected function setUp(): void
    {
        parent::setUp();

        Setting::setValue(Setting::KEY_MAX_CANS_PER_CUSTOMER_PER_DAY, 5, 'integer');
        Setting::setValue(Setting::KEY_GLOBAL_DAILY_ORDER_CAP, 100, 'integer');
        Setting::setValue(Setting::KEY_MIN_ORDER_QTY, 1, 'integer');
        Setting::setValue(Setting::KEY_CUTOFF_TIME, '23:59', 'string');

        $this->customer = User::factory()->create(['role_as' => User::ROLE_CUSTOMER, 'phone' => '+919000000099']);
        $this->customer->userDetail()->create([
            'user_id' => $this->customer->id,
            'phone' => '+919000000099',
            'pin_code' => '600001',
            'address' => 'Test address',
        ]);

        $category = \App\Models\Category::create([
            'name' => 'Test',
            'slug' => 'test',
            'description' => 'Test',
            'meta_title' => 'Test',
            'meta_keyword' => 'Test',
            'meta_description' => 'Test',
            'status' => 0,
        ]);

        $this->product = Product::create([
            'category_id' => $category->id,
            'name' => 'Test 20L Can',
            'slug' => 'test-20l',
            'brand' => 'Surya',
            'original_price' => 50,
            'selling_price' => 40,
            'quantity' => 100,
            'unit' => '20L',
            'capacity_litres' => 20,
            'status' => 0,
        ]);

        $this->slot = DeliverySlot::create([
            'name' => 'Morning',
            'start_time' => '07:00',
            'end_time' => '11:00',
            'capacity' => 10,
            'is_active' => true,
        ]);
    }

    public function test_customer_can_place_order_within_limits(): void
    {
        $address = $this->customer->addresses()->create([
            'label' => 'Home',
            'address_line' => '12 MG Road',
            'is_default' => true,
        ]);

        $response = $this->actingAs($this->customer, 'sanctum')->postJson('/api/v1/orders', [
            'address_id' => $address->id,
            'items' => [['product_id' => $this->product->id, 'quantity' => 2]],
            'delivery_date' => now()->addDay()->format('Y-m-d'),
            'slot_id' => $this->slot->id,
            'payment_mode' => 'cash',
        ]);

        $response->assertCreated()->assertJsonPath('data.status', Order::STATUS_PLACED);
        $this->assertEquals(98, $this->product->fresh()->quantity);
    }

    public function test_max_cans_per_day_is_enforced(): void
    {
        $address = $this->customer->addresses()->create([
            'label' => 'Home',
            'address_line' => '12 MG Road',
            'is_default' => true,
        ]);

        $response = $this->actingAs($this->customer, 'sanctum')->postJson('/api/v1/orders', [
            'address_id' => $address->id,
            'items' => [['product_id' => $this->product->id, 'quantity' => 6]],
            'delivery_date' => now()->addDay()->format('Y-m-d'),
            'slot_id' => $this->slot->id,
        ]);

        $response->assertStatus(422)->assertJsonPath('errors.0.code', 'max_cans_per_day');
    }

    public function test_slot_capacity_is_enforced(): void
    {
        $this->slot->update(['capacity' => 1]);
        $date = now()->addDay()->format('Y-m-d');

        Order::create([
            'user_id' => $this->customer->id,
            'tracking_no' => 'SWC-TEST0001',
            'fullname' => 'Test',
            'email' => '',
            'phone' => '+919000000099',
            'pincode' => '600001',
            'address' => 'Test',
            'status_message' => Order::STATUS_PLACED,
            'payment_mode' => 'cash',
            'delivery_date' => $date,
            'slot_id' => $this->slot->id,
            'total_cans' => 1,
            'total_amount' => 40,
        ]);

        $address = $this->customer->addresses()->create([
            'label' => 'Home',
            'address_line' => '12 MG Road',
            'is_default' => true,
        ]);

        $response = $this->actingAs($this->customer, 'sanctum')->postJson('/api/v1/orders', [
            'address_id' => $address->id,
            'items' => [['product_id' => $this->product->id, 'quantity' => 1]],
            'delivery_date' => $date,
            'slot_id' => $this->slot->id,
        ]);

        $response->assertStatus(422)->assertJsonPath('errors.0.code', 'slot_full');
    }
}
