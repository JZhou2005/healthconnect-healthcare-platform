<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->ensureClinicalEncountersTable();
        $this->ensurePrescriptionOrdersTable();
        $this->ensureMedicationsTable();
    }

    private function ensureClinicalEncountersTable(): void
    {
        if (! Schema::hasTable('clinical_encounters')) {
            Schema::create('clinical_encounters', function (Blueprint $table) {
                $table->id();
                $table->foreignId('patient_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('doctor_id')->constrained('users')->cascadeOnDelete();
                $table->unsignedBigInteger('appointment_id')->nullable();
                $table->text('symptoms');
                $table->string('vitals');
                $table->text('diagnosis');
                $table->text('private_notes')->nullable();
                $table->dateTime('encounter_date');
                $table->timestamps();
                $table->index(['patient_id', 'encounter_date']);
            });

            return;
        }

        $columns = [
            'patient_id' => fn (Blueprint $table) => $table->foreignId('patient_id')->nullable()->after('id')->constrained('users')->cascadeOnDelete(),
            'doctor_id' => fn (Blueprint $table) => $table->foreignId('doctor_id')->nullable()->after('patient_id')->constrained('users')->cascadeOnDelete(),
            'appointment_id' => fn (Blueprint $table) => $table->unsignedBigInteger('appointment_id')->nullable()->after('doctor_id'),
            'symptoms' => fn (Blueprint $table) => $table->text('symptoms')->nullable()->after('appointment_id'),
            'vitals' => fn (Blueprint $table) => $table->string('vitals')->nullable()->after('symptoms'),
            'diagnosis' => fn (Blueprint $table) => $table->text('diagnosis')->nullable()->after('vitals'),
            'private_notes' => fn (Blueprint $table) => $table->text('private_notes')->nullable()->after('diagnosis'),
            'encounter_date' => fn (Blueprint $table) => $table->dateTime('encounter_date')->nullable()->after('private_notes'),
        ];

        foreach ($columns as $name => $definition) {
            if (! Schema::hasColumn('clinical_encounters', $name)) {
                Schema::table('clinical_encounters', $definition);
            }
        }
    }

    private function ensurePrescriptionOrdersTable(): void
    {
        if (! Schema::hasTable('prescription_orders')) {
            Schema::create('prescription_orders', function (Blueprint $table) {
                $table->id();
                $table->foreignId('clinical_encounter_id')->constrained('clinical_encounters')->cascadeOnDelete();
                $table->string('medication_name');
                $table->string('dosage');
                $table->string('frequency');
                $table->string('duration');
                $table->text('instructions')->nullable();
                $table->string('status', 20)->default('DRAFT');
                $table->timestamps();
            });

            return;
        }

        $columns = [
            'clinical_encounter_id' => fn (Blueprint $table) => $table->foreignId('clinical_encounter_id')->nullable()->after('id')->constrained('clinical_encounters')->cascadeOnDelete(),
            'medication_name' => fn (Blueprint $table) => $table->string('medication_name')->nullable()->after('clinical_encounter_id'),
            'dosage' => fn (Blueprint $table) => $table->string('dosage')->nullable()->after('medication_name'),
            'frequency' => fn (Blueprint $table) => $table->string('frequency')->nullable()->after('dosage'),
            'duration' => fn (Blueprint $table) => $table->string('duration')->nullable()->after('frequency'),
            'instructions' => fn (Blueprint $table) => $table->text('instructions')->nullable()->after('duration'),
            'status' => fn (Blueprint $table) => $table->string('status', 20)->default('DRAFT')->after('instructions'),
        ];

        foreach ($columns as $name => $definition) {
            if (! Schema::hasColumn('prescription_orders', $name)) {
                Schema::table('prescription_orders', $definition);
            }
        }
    }

    private function ensureMedicationsTable(): void
    {
        if (Schema::hasTable('medications')) {
            return;
        }

        Schema::create('medications', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('dosage_unit')->default('500mg');
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->text('description')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        // Clinical data is retained intentionally; rollback must not delete records.
    }
};
