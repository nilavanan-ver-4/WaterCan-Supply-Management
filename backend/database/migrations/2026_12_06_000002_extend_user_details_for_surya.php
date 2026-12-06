<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Surya Water Can customer profile extensions:
     * area/route for delivery grouping, per-customer rate, deposit,
     * empty-can balance, outstanding balance, and block flag.
     */
    public function up(): void
    {
        Schema::table('user_details', function (Blueprint $table) {
            $table->string('area')->nullable()->after('address');
            $table->string('route')->nullable()->after('area');
            $table->decimal('per_can_rate', 10, 2)->nullable()->after('route');
            $table->decimal('deposit_amount', 10, 2)->default(0)->after('per_can_rate');
            $table->integer('empty_can_balance')->default(0)->after('deposit_amount');
            $table->decimal('outstanding_balance', 10, 2)->default(0)->after('empty_can_balance');
            $table->boolean('is_blocked')->default(false)->after('outstanding_balance');
            $table->string('blocked_reason')->nullable()->after('is_blocked');
        });
    }

    public function down(): void
    {
        Schema::table('user_details', function (Blueprint $table) {
            $table->dropColumn([
                'area',
                'route',
                'per_can_rate',
                'deposit_amount',
                'empty_can_balance',
                'outstanding_balance',
                'is_blocked',
                'blocked_reason',
            ]);
        });
    }
};
