<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Lets the database itself refuse two active appointments for the same doctor at the same time.
 *
 * `active_slot` holds the appointment time while the appointment is active and is NULL once it
 * is cancelled. The unique index on (doctor_id, active_slot) then allows only one active booking
 * per slot. MySQL, PostgreSQL and SQLite all allow many NULLs in a unique index, so cancelled
 * appointments never block the slot from being booked again.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dateTime('active_slot')->nullable()->after('appointment_date');
        });

        // Fill the new column for appointments that already exist.
        DB::table('appointments')
            ->where('status', '!=', 'cancelled')
            ->update(['active_slot' => DB::raw('appointment_date')]);

        Schema::table('appointments', function (Blueprint $table) {
            $table->unique(['doctor_id', 'active_slot'], 'appointments_doctor_active_slot_unique');
        });
    }

    public function down(): void
    {
        Schema::table('appointments', function (Blueprint $table) {
            $table->dropUnique('appointments_doctor_active_slot_unique');
            $table->dropColumn('active_slot');
        });
    }
};
