<?php

namespace Tests\Feature;

use App\Models\ClinicalEncounter;
use App\Models\Medication;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Member3SchemaCompatibilityTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->artisan('migrate:fresh', ['--force' => true])->assertExitCode(0);
    }

    private function encounter(): ClinicalEncounter
    {
        return ClinicalEncounter::create([
            'patient_id' => User::factory()->create(['role' => 'patient'])->id,
            'doctor_id' => User::factory()->create(['role' => 'doctor'])->id,
            'symptoms' => 'Cough', 'vitals' => 'Normal', 'diagnosis' => 'Cold', 'encounter_date' => now(),
        ]);
    }

    public function test_optional_booking_deletion_preserves_medical_record(): void
    {
        $record = $this->encounter();
        $booking = DB::table('appointment_bookings')->insertGetId([]);
        $record->update(['booking_id' => $booking]);
        DB::table('appointment_bookings')->where('id', $booking)->delete();
        $this->assertNull($record->fresh()->booking_id);
        $this->assertDatabaseCount('clinical_encounters', 1);
    }

    public function test_legacy_links_are_backfilled_without_deleting_legacy_data(): void
    {
        Schema::table('prescription_orders', fn (Blueprint $table) => $table->unsignedBigInteger('encounter_id')->nullable());
        Schema::table('prescription_orders', fn (Blueprint $table) => $table->unsignedBigInteger('clinical_encounter_id')->nullable()->change());
        $encounter = $this->encounter();
        $medication = Medication::create(['name' => 'Legacy medicine', 'stock_quantity' => 5]);
        $id = DB::table('prescription_orders')->insertGetId(['encounter_id' => $encounter->id, 'medication_name' => 'Legacy medicine', 'dosage' => '1', 'frequency' => 'Daily', 'duration' => '2 days', 'status' => 'ISSUED']);
        $migration = require database_path('migrations/2026_09_05_000001_secure_member3_clinical_schema.php');
        $migration->up();
        $this->assertDatabaseHas('prescription_orders', ['id' => $id, 'encounter_id' => $encounter->id, 'clinical_encounter_id' => $encounter->id, 'medication_id' => $medication->id, 'status' => 'ISSUED']);
        $this->assertSame(5, $medication->fresh()->stock_quantity);
    }

    public function test_conflicting_legacy_links_stop_without_overwriting_them(): void
    {
        Schema::table('prescription_orders', fn (Blueprint $table) => $table->unsignedBigInteger('encounter_id')->nullable());
        $first = $this->encounter();
        $second = $this->encounter();
        $id = DB::table('prescription_orders')->insertGetId(['encounter_id' => $first->id, 'clinical_encounter_id' => $second->id, 'medication_name' => 'Legacy medicine', 'dosage' => '1', 'frequency' => 'Daily', 'duration' => '2 days']);
        $migration = require database_path('migrations/2026_09_05_000001_secure_member3_clinical_schema.php');
        try {
            $migration->up();
            $this->fail('Conflicting links must require review.');
        } catch (\RuntimeException $exception) {
            $this->assertStringContainsString('Conflicting or orphaned', $exception->getMessage());
        }
        $this->assertDatabaseHas('prescription_orders', ['id' => $id, 'encounter_id' => $first->id, 'clinical_encounter_id' => $second->id]);
    }
}
