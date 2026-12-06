<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoUserSeeder extends Seeder
{
    /**
     * Demo accounts (change passwords in production!).
     *
     *  - Admin:  admin@surya.local / admin123
     *  - Staff:  staff@surya.local / staff123
     *  - Customer: phone +919000000001 (login via OTP; in local the OTP is
     *    returned in the API response / written to the Laravel log)
     */
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@surya.local'],
            [
                'name' => 'Surya Admin',
                'phone' => '+919000000000',
                'password' => Hash::make('admin123'),
                'role_as' => User::ROLE_ADMIN,
            ]
        );
        $admin->userDetail()->firstOrCreate(
            ['user_id' => $admin->id],
            ['phone' => '+919000000000', 'pin_code' => '', 'address' => 'Surya Water Can HQ']
        );

        $staff = User::updateOrCreate(
            ['email' => 'staff@surya.local'],
            [
                'name' => 'Delivery Staff',
                'phone' => '+919000000002',
                'password' => Hash::make('staff123'),
                'role_as' => User::ROLE_STAFF,
            ]
        );
        $staff->userDetail()->firstOrCreate(
            ['user_id' => $staff->id],
            ['phone' => '+919000000002', 'pin_code' => '', 'address' => 'Surya Water Can HQ']
        );

        $customer = User::updateOrCreate(
            ['phone' => '+919000000001'],
            [
                'name' => 'Demo Customer',
                'email' => null,
                'password' => null,
                'role_as' => User::ROLE_CUSTOMER,
            ]
        );
        $customer->userDetail()->firstOrCreate(
            ['user_id' => $customer->id],
            [
                'phone' => '+919000000001',
                'pin_code' => '600001',
                'address' => '12, MG Road, Chennai',
                'area' => 'Central',
                'route' => 'Route A',
                'per_can_rate' => 40,
                'deposit_amount' => 300,
                'empty_can_balance' => 0,
                'outstanding_balance' => 0,
            ]
        );
        $customer->addresses()->firstOrCreate(
            ['user_id' => $customer->id, 'label' => 'Home'],
            [
                'address_line' => '12, MG Road, Chennai',
                'area' => 'Central',
                'route' => 'Route A',
                'pin_code' => '600001',
                'lat' => 13.0827,
                'lng' => 80.2707,
                'is_default' => true,
            ]
        );
    }
}
