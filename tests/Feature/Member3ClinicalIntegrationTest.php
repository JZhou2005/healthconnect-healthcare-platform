<?php

namespace Tests\Feature;

use App\Models\ClinicalEncounter;
use App\Models\Medication;
use App\Models\PrescriptionOrder;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class Member3ClinicalIntegrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('role')->default('patient');
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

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
        });

        Schema::create('prescription_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('clinical_encounter_id')->constrained('clinical_encounters')->cascadeOnDelete();
            $table->unsignedBigInteger('medication_id')->nullable();
            $table->string('medication_name');
            $table->string('dosage');
            $table->string('frequency');
            $table->string('duration');
            $table->text('instructions')->nullable();
            $table->string('status', 20)->default('DRAFT');
            $table->timestamps();
        });

        Schema::create('medications', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('dosage_unit')->default('500mg');
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id('notification_id');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 50);
            $table->string('message', 200);
            $table->string('type', 40);
            $table->string('status', 10)->default('unread');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('created_at')->useCurrent();
        });
    }

    protected function tearDown(): void
    {
        Schema::dropIfExists('notifications');
        Schema::dropIfExists('prescription_orders');
        Schema::dropIfExists('clinical_encounters');
        Schema::dropIfExists('medications');
        Schema::dropIfExists('users');

        parent::tearDown();
    }

    public function test_doctor_can_record_an_encounter_and_patient_sees_masked_history(): void
    {
        $doctor = User::factory()->create(['role' => 'doctor']);
        $patient = User::factory()->create(['role' => 'patient']);

        $this->actingAs($doctor)->post(route('encounters.store'), [
            'patient_id' => $patient->id,
            'encounter_date' => now()->format('Y-m-d H:i:s'),
            'vitals' => 'BP 120/80',
            'symptoms' => 'Mild headache',
            'diagnosis' => 'Tension headache',
            'private_notes' => 'Confidential follow-up note',
        ])->assertRedirect();

        $encounter = ClinicalEncounter::firstOrFail();

        $this->actingAs($doctor)
            ->get(route('encounters.show', $encounter))
            ->assertOk()
            ->assertSee('Confidential follow-up note');

        $this->actingAs($patient)
            ->get(route('patient.records.index'))
            ->assertOk()
            ->assertSee('Tension headache')
            ->assertSee('Doctor confidential notes are not displayed')
            ->assertDontSee('Confidential follow-up note');
    }

    public function test_issued_prescription_reduces_stock_and_calls_notification_endpoint(): void
    {
        Http::fake(['*' => Http::response(['status' => 'RECEIVED'], 200)]);

        $doctor = User::factory()->create(['role' => 'doctor']);
        $patient = User::factory()->create(['role' => 'patient']);
        $encounter = ClinicalEncounter::create([
            'patient_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'symptoms' => 'Cough',
            'vitals' => 'Normal',
            'diagnosis' => 'Common cold',
            'encounter_date' => now(),
        ]);
        $medication = Medication::create(['name' => 'Paracetamol', 'dosage_unit' => '500mg Tablet', 'stock_quantity' => 3]);

        $this->actingAs($doctor)->post(route('prescriptions.store'), [
            'clinical_encounter_id' => $encounter->id,
            'medication_id' => $medication->id,
            'dosage' => '1 tablet',
            'frequency' => 'Three times daily',
            'duration' => '5 days',
            'status' => 'DRAFT',
        ])->assertRedirect(route('encounters.show', $encounter));

        $prescription = PrescriptionOrder::firstOrFail();
        $this->patch(route('prescriptions.updateStatus', $prescription), ['status' => 'AUTHORIZED'])->assertSessionHasNoErrors();
        $this->patch(route('prescriptions.updateStatus', $prescription), ['status' => 'ISSUED'])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('prescription_orders', [
            'clinical_encounter_id' => $encounter->id,
            'status' => 'ISSUED',
        ]);
        $this->assertDatabaseHas('medications', ['name' => 'Paracetamol', 'stock_quantity' => 2]);
        Http::assertSent(fn ($request) => $request->data()['event'] === 'PRESCRIPTION_ISSUED');
    }

    public function test_prescription_notification_api_stores_member4_dashboard_notification(): void
    {
        $patient = User::factory()->create(['role' => 'patient']);

        $this->postJson('/api/v1/notifications', [
            'requestId' => 'REQ-TEST-001',
            'timestamp' => now()->toIso8601String(),
            'event' => 'PRESCRIPTION_ISSUED',
            'prescription_id' => 10,
            'patient_id' => $patient->id,
            'medication' => 'Paracetamol',
        ])->assertOk()->assertJsonPath('status', 'RECEIVED');

        $this->assertDatabaseHas('notifications', [
            'user_id' => $patient->id,
            'title' => 'Prescription Update',
            'type' => 'prescription_update',
            'status' => 'unread',
        ]);
    }
}
