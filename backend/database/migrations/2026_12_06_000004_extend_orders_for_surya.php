<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Surya Water Can order extensions. The template orders table stores
     * tracking_no/fullname/email/phone/pincode/address/status_message/
     * payment_mode/payment_id. We add delivery scheduling, assignment,
     * totals, and payment/empty-can tracking without editing the SQL dump.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('customer_address_id')->nullable()->after('user_id');
            $table->date('delivery_date')->nullable()->after('payment_id');
            $table->unsignedBigInteger('slot_id')->nullable()->after('delivery_date');
            $table->unsignedBigInteger('delivery_staff_id')->nullable()->after('slot_id');
            $table->string('area')->nullable()->after('delivery_staff_id');
            $table->string('route')->nullable()->after('area');
            $table->integer('total_cans')->default(0)->after('route');
            $table->decimal('total_amount', 10, 2)->default(0)->after('total_cans');
            $table->decimal('amount_paid', 10, 2)->default(0)->after('total_amount');
            $table->string('payment_status')->default('unpaid')->after('amount_paid');
            $table->integer('empty_cans_returned')->default(0)->after('payment_status');
            $table->decimal('deposit_applied', 10, 2)->default(0)->after('empty_cans_returned');
            $table->decimal('per_can_rate_applied', 10, 2)->nullable()->after('deposit_applied');
            $table->string('cancelled_reason')->nullable()->after('per_can_rate_applied');
            $table->timestamp('estimated_delivery_at')->nullable()->after('cancelled_reason');
            $table->timestamp('delivered_at')->nullable()->after('estimated_delivery_at');
            $table->text('notes')->nullable()->after('delivered_at');

            $table->foreign('customer_address_id')->references('id')->on('customer_addresses')->nullOnDelete();
            $table->foreign('slot_id')->references('id')->on('delivery_slots')->nullOnDelete();
            $table->foreign('delivery_staff_id')->references('id')->on('users')->nullOnDelete();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->index(['delivery_date', 'slot_id']);
            $table->index(['status_message', 'delivery_date']);
            $table->index(['area', 'delivery_date']);
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['delivery_date', 'slot_id']);
            $table->dropIndex(['status_message', 'delivery_date']);
            $table->dropIndex(['area', 'delivery_date']);
            $table->dropForeign(['customer_address_id']);
            $table->dropForeign(['slot_id']);
            $table->dropForeign(['delivery_staff_id']);
            $table->dropColumn([
                'customer_address_id',
                'delivery_date',
                'slot_id',
                'delivery_staff_id',
                'area',
                'route',
                'total_cans',
                'total_amount',
                'amount_paid',
                'payment_status',
                'empty_cans_returned',
                'deposit_applied',
                'per_can_rate_applied',
                'cancelled_reason',
                'estimated_delivery_at',
                'delivered_at',
                'notes',
            ]);
        });
    }
};
