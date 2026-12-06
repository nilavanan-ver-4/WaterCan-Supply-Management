<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Surya Water Can: allow phone-OTP customers who have no email/password.
     * Template users table requires email + password; OTP users are phone-only.
     * We add a unique phone column and relax email/password to nullable.
     * The imported SQL file is never edited — all changes are migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 20)->nullable()->unique()->after('email');
        });

        // Relax NOT NULL on email/password for phone-only accounts.
        // Use raw SQL so no doctrine/dbal dependency is needed on Laravel 10.
        DB::statement('ALTER TABLE `users` MODIFY `email` VARCHAR(255) NULL');
        DB::statement('ALTER TABLE `users` MODIFY `password` VARCHAR(255) NULL');
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('phone');
        });
        DB::statement('ALTER TABLE `users` MODIFY `email` VARCHAR(255) NOT NULL');
        DB::statement('ALTER TABLE `users` MODIFY `password` VARCHAR(255) NOT NULL');
    }
};
