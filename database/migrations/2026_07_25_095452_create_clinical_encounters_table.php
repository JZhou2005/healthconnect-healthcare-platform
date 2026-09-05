<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */

    public function up(): void
    {
        Schema::create('clinical_encounters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('users')->onDelete('cascade');
            $table->foreignId('booking_id')->constrained('appointment_bookings')->onDelete('cascade');
            $table->foreignId('doctor_id')->constrained('users')->onDelete('cascade');
            $table->unsignedBigInteger('appointment_id')->nullable();
            $table->foreignId('booking_id')->nullable();
            $table->text('symptoms')->nullable();
            $table->text('vitals')->nullable();
            $table->text('diagnosis');
            $table->text('private_notes')->nullable();
            $table->dateTime('encounter_date');
            $table->text('treatment_notes')->nullable();
            $table->timestamps();
        });
    }



    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clinical_encounters');
    }
};
