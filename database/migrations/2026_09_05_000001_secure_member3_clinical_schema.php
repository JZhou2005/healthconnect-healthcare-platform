<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // SQLite table rebuilds require foreign keys disabled outside a transaction.
    public $withinTransaction = false;

    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            Schema::withoutForeignKeyConstraints(fn () => $this->upgrade());
        } else {
            $this->upgrade();
        }
    }

    private function upgrade(): void
    {
        // Validate legacy links before changing any data; ambiguous records need review.
        if (Schema::hasColumn('prescription_orders', 'encounter_id')) {
            foreach (DB::table('prescription_orders')->whereNotNull('encounter_id')->cursor() as $row) {
                if (($row->clinical_encounter_id !== null && $row->clinical_encounter_id != $row->encounter_id)
                    || ! DB::table('clinical_encounters')->where('id', $row->encounter_id)->exists()) {
                    throw new RuntimeException('Conflicting or orphaned prescription encounter links. Review legacy records before migrating.');
                }
            }
            DB::table('prescription_orders')->whereNull('clinical_encounter_id')->update(['clinical_encounter_id' => DB::raw('encounter_id')]);
            // Retain the legacy column for team compatibility, but allow canonical-only inserts.
            Schema::table('prescription_orders', fn (Blueprint $table) => $table->unsignedBigInteger('encounter_id')->nullable()->change());
        }

        if (! Schema::hasColumn('clinical_encounters', 'booking_id')) {
            Schema::table('clinical_encounters', fn (Blueprint $table) => $table->foreignId('booking_id')->nullable()->constrained('appointment_bookings')->nullOnDelete());
        } else {
            $this->replaceForeignKey('clinical_encounters', 'booking_id', 'appointment_bookings', true);
        }
        $this->replaceForeignKey('clinical_encounters', 'patient_id', 'users');
        $this->replaceForeignKey('clinical_encounters', 'doctor_id', 'users');
        $this->replaceForeignKey('prescription_orders', 'clinical_encounter_id', 'clinical_encounters');

        if (! Schema::hasColumn('prescription_orders', 'medication_id')) {
            Schema::table('prescription_orders', fn (Blueprint $table) => $table->foreignId('medication_id')->nullable()->constrained('medications')->restrictOnDelete());
        }
        DB::table('prescription_orders')->whereNull('medication_id')->orderBy('id')->chunkById(100, function ($rows) {
            foreach ($rows as $row) {
                $matches = DB::table('medications')->where('name', $row->medication_name)->pluck('id');
                if ($matches->count() === 1) {
                    DB::table('prescription_orders')->where('id', $row->id)->update(['medication_id' => $matches->first()]);
                }
            }
        });
    }

    private function replaceForeignKey(string $tableName, string $column, string $parent, bool $nullable = false): void
    {
        foreach (Schema::getForeignKeys($tableName) as $key) {
            if ($key['columns'] === [$column]) {
                Schema::table($tableName, fn (Blueprint $table) => $table->dropForeign([$column]));
            }
        }
        Schema::table($tableName, function (Blueprint $table) use ($column, $parent, $nullable) {
            if ($nullable) {
                $table->unsignedBigInteger($column)->nullable()->change();
            }
            $foreign = $table->foreign($column)->references('id')->on($parent);
            $nullable ? $foreign->nullOnDelete() : $foreign->restrictOnDelete();
        });
    }

    public function down(): void
    {
        // Forward-only compatibility migration: preserve all medical data and links.
    }
};
