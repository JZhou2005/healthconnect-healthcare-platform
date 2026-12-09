<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('prescription_orders')) {
            return;
        }
        Schema::create('prescription_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinical_encounter_id')->constrained('clinical_encounters')->restrictOnDelete();
            $table->string('medication_name');
            $table->string('dosage');
            $table->string('frequency');
            $table->string('duration');
            $table->text('instructions')->nullable();
            $table->string('status', 20)->default('DRAFT');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Medical records are intentionally retained.
    }
};
