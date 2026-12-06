<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Surya Water Can product extensions: unit label (20L can / 1L / 5L bottle),
     * capacity in litres, and low-stock threshold for admin alerts.
     * `quantity` (from the template) is used as current stock.
     */
    public function up(): void
    {
        Schema::table('product', function (Blueprint $table) {
            $table->string('unit')->nullable()->after('brand');
            $table->decimal('capacity_litres', 6, 2)->nullable()->after('unit');
            $table->integer('low_stock_threshold')->default(5)->after('quantity');
        });
    }

    public function down(): void
    {
        Schema::table('product', function (Blueprint $table) {
            $table->dropColumn(['unit', 'capacity_litres', 'low_stock_threshold']);
        });
    }
};
