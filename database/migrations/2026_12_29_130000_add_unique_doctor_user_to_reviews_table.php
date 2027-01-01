<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * One review per patient per doctor, enforced by the database as well as by ReviewController.
 * If an existing database already has two reviews from the same patient for the same doctor,
 * delete one of them before running this migration.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->unique(['doctor_id', 'user_id'], 'reviews_doctor_user_unique');
        });
    }

    public function down(): void
    {
        Schema::table('reviews', function (Blueprint $table) {
            $table->dropUnique('reviews_doctor_user_unique');
        });
    }
};
