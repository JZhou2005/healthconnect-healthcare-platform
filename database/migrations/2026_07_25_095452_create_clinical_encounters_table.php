<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('clinical_encounters')) {
            return;
        }
        Schema::create('clinical_encounters', function (Blueprint $table) {
            $table->id();
            $table->foreignId('patient_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('doctor_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('booking_id')->nullable()->constrained('appointment_bookings')->nullOnDelete();
            $table->unsignedBigInteger('appointment_id')->nullable();
            $table->text('symptoms');
            $table->string('vitals');
            $table->text('diagnosis');
            $table->text('private_notes')->nullable();
            $table->text('treatment_notes')->nullable(); // Retain team schema compatibility.
            $table->dateTime('encounter_date');
            $table->timestamps();
            $table->index(['patient_id', 'encounter_date']);
        });
    }

    public function down(): void
    {
        // Medical records are intentionally retained.
    }
};
