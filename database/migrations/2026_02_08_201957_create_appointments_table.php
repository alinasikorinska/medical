<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
   public function up(): void {
    Schema::create('appointments', function (Blueprint $table) {
        $table->id();
        $table->foreignId('user_id')->nullable()->constrained('users')->onDelete('set null');
        $table->string('full_name'); 
        $table->string('email');
        $table->string('phone');
        $table->foreignId('doctor_id')->constrained('users')->onDelete('cascade');
        $table->dateTime('appointment_date');
        $table->enum('status', ['created', 'pending', 'unpaid', 'confirmed', 'cancelled'])->default('created');
        $table->text('notes')->nullable(); 
        $table->text('doctor_comments')->nullable();
        $table->timestamp('created_at')->useCurrent();
        $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();


    });
}

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('appointments');
    }
};
