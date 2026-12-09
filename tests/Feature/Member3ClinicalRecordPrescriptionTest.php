<?php

namespace Tests\Feature;

use App\Models\ClinicalEncounter;
use App\Models\Medication;
use App\Models\PrescriptionOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class Member3ClinicalRecordPrescriptionTest extends TestCase
{
    use RefreshDatabase;

    private User $doctor;

    private User $patient;

    private ClinicalEncounter $encounter;

    private Medication $medication;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake();
        $this->doctor = User::factory()->create(['role' => 'doctor']);
        $this->patient = User::factory()->create(['role' => 'patient', 'name' => 'John Doe']);
        $this->encounter = ClinicalEncounter::create($this->clinicalData() + ['patient_id' => $this->patient->id, 'doctor_id' => $this->doctor->id]);
        $this->medication = Medication::create(['name' => 'Test medicine', 'stock_quantity' => 2]);
    }

    private function clinicalData(): array
    {
        return ['symptoms' => 'Headache', 'vitals' => 'BP 120/80', 'diagnosis' => 'Tension headache', 'private_notes' => 'SECRET-CLINICAL-NOTE', 'encounter_date' => '2026-09-01 10:00:00'];
    }

    private function prescription(string $status = 'DRAFT'): PrescriptionOrder
    {
        return $this->encounter->prescriptions()->create($this->prescriptionData() + ['medication_name' => $this->medication->name, 'status' => $status]);
    }

    private function prescriptionData(): array
    {
        return ['medication_id' => $this->medication->id, 'dosage' => '1 tablet', 'frequency' => 'Daily', 'duration' => '3 days', 'instructions' => 'After food'];
    }

    public function test_patient_cannot_access_doctor_creation(): void
    {
        $this->actingAs($this->patient)->get(route('encounters.create'))->assertForbidden();
        $this->post(route('encounters.store'), $this->clinicalData())->assertForbidden();
    }

    public function test_doctor_creates_encounter_with_server_identity(): void
    {
        $this->actingAs($this->doctor)->post(route('encounters.store'), $this->clinicalData() + ['patient_id' => $this->patient->id, 'doctor_id' => $this->patient->id])->assertRedirect();
        $this->assertEquals($this->doctor->id, ClinicalEncounter::latest('id')->first()->doctor_id);
        $this->get(route('encounters.create', ['patient_id' => $this->patient->id]))->assertOk()->assertSee('selected');
    }

    public function test_doctor_edits_own_record_without_changing_identity(): void
    {
        $this->actingAs($this->doctor)->get(route('encounters.edit', $this->encounter))->assertOk();
        $this->put(route('encounters.update', $this->encounter), array_replace($this->clinicalData(), ['diagnosis' => 'Updated', 'patient_id' => $this->doctor->id, 'booking_id' => 999]))->assertRedirect();
        $this->assertDatabaseHas('clinical_encounters', ['id' => $this->encounter->id, 'diagnosis' => 'Updated', 'patient_id' => $this->patient->id, 'booking_id' => null]);
    }

    public function test_doctor_cannot_access_another_doctors_encounter(): void
    {
        $other = User::factory()->create(['role' => 'doctor']);
        $this->actingAs($other)->get(route('encounters.edit', $this->encounter))->assertForbidden();
        $this->get(route('encounters.show', $this->encounter))->assertForbidden();
        $this->put(route('encounters.update', $this->encounter), $this->clinicalData())->assertForbidden();
        $this->get(route('encounters.index'))->assertDontSee('Tension headache');
        $this->get(route('prescriptions.create', ['encounter_id' => $this->encounter->id]))->assertForbidden();
        $this->post(route('prescriptions.store'), $this->prescriptionData() + ['clinical_encounter_id' => $this->encounter->id])->assertForbidden();
        $rx = $this->prescription();
        $this->put(route('prescriptions.update', $rx), $this->prescriptionData())->assertForbidden();
        $this->patch(route('prescriptions.updateStatus', $rx), ['status' => 'AUTHORIZED'])->assertForbidden();
    }

    public function test_patient_history_is_scoped_and_filters_work(): void
    {
        $other = User::factory()->create(['role' => 'patient']);
        ClinicalEncounter::create(array_replace($this->clinicalData(), ['diagnosis' => 'OTHER-PATIENT-DIAGNOSIS']) + ['patient_id' => $other->id, 'doctor_id' => $this->doctor->id]);
        $this->actingAs($this->patient)->get(route('patient.records.index'))->assertOk()->assertSee('Tension headache')->assertDontSee('OTHER-PATIENT-DIAGNOSIS');
        $this->get(route('patient.records.index', ['from' => '2026-09-02']))->assertDontSee('Tension headache');
        $this->get(route('patient.records.index', ['doctor' => 'NONEXISTENT']))->assertDontSee('Tension headache');
        $this->get(route('patient.records.index', ['from' => '2026-09-03', 'to' => '2026-09-01']))->assertSessionHasErrors('to');
        $this->get(route('patient.records.index', ['from' => 'invalid']))->assertSessionHasErrors('from');
    }

    public function test_patient_cannot_open_other_patients_record(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'patient']))->get(route('patient.records.show', $this->encounter))->assertForbidden();
    }

    public function test_patient_never_receives_private_notes_or_drafts(): void
    {
        $rx = $this->prescription();
        $this->actingAs($this->patient)->get(route('patient.records.index'))->assertDontSee('SECRET-CLINICAL-NOTE')
            ->assertViewHas('encounters', fn ($rows) => $rows->first()->private_notes !== 'SECRET-CLINICAL-NOTE' && $rows->first()->prescriptions->isEmpty());
        $this->get(route('patient.records.show', $this->encounter))->assertOk()->assertDontSee('SECRET-CLINICAL-NOTE')->assertDontSee('Test medicine');
        $rx->update(['status' => 'AUTHORIZED']);
        $this->get(route('patient.records.show', $this->encounter))->assertSee('Test medicine')->assertSee('After food')->assertSee('3 days')->assertSee('Print record');
    }

    public function test_draft_can_be_created_and_edited(): void
    {
        $this->actingAs($this->doctor)->post(route('prescriptions.store'), $this->prescriptionData() + ['clinical_encounter_id' => $this->encounter->id, 'status' => 'ISSUED'])->assertRedirect();
        $rx = PrescriptionOrder::firstOrFail();
        $this->assertSame('DRAFT', $rx->status);
        $this->get(route('prescriptions.edit', $rx))->assertOk();
        $this->put(route('prescriptions.update', $rx), array_replace($this->prescriptionData(), ['dosage' => '2 tablets']))->assertRedirect();
        $this->assertSame('2 tablets', $rx->fresh()->dosage);
    }

    public function test_authorized_and_issued_contents_cannot_be_edited(): void
    {
        $this->actingAs($this->doctor);
        foreach (['AUTHORIZED', 'ISSUED'] as $status) {
            $rx = $this->prescription($status);
            $this->get(route('prescriptions.edit', $rx))->assertForbidden();
            $this->put(route('prescriptions.update', $rx), $this->prescriptionData())->assertForbidden();
        }
    }

    public function test_issue_deducts_stock_once_and_disallows_reversal(): void
    {
        $rx = $this->prescription();
        $this->actingAs($this->doctor)->patch(route('prescriptions.updateStatus', $rx), ['status' => 'ISSUED'])->assertSessionHasErrors('status');
        $this->patch(route('prescriptions.updateStatus', $rx), ['status' => 'AUTHORIZED'])->assertSessionHasNoErrors();
        $this->patch(route('prescriptions.updateStatus', $rx), ['status' => 'ISSUED'])->assertSessionHasNoErrors();
        $this->patch(route('prescriptions.updateStatus', $rx), ['status' => 'ISSUED'])->assertSessionHasNoErrors();
        $this->assertSame(1, $this->medication->fresh()->stock_quantity);
        $this->assertSame('ISSUED', $rx->fresh()->status);
        Http::assertSentCount(1);
        foreach (['DRAFT', 'AUTHORIZED'] as $status) {
            $this->patch(route('prescriptions.updateStatus', $rx), ['status' => $status])->assertSessionHasErrors('status');
        }
        $this->assertSame('ISSUED', $rx->fresh()->status);
    }

    public function test_out_of_stock_and_missing_medication_cannot_issue(): void
    {
        $rx = $this->prescription('AUTHORIZED');
        $this->medication->update(['stock_quantity' => 0]);
        $this->actingAs($this->doctor)->patch(route('prescriptions.updateStatus', $rx), ['status' => 'ISSUED'])->assertSessionHasErrors('status');
        $this->assertSame('AUTHORIZED', $rx->fresh()->status);
        $this->assertSame(0, $this->medication->fresh()->stock_quantity);
        $rx->update(['medication_id' => null]);
        $this->patch(route('prescriptions.updateStatus', $rx), ['status' => 'ISSUED'])->assertSessionHasErrors('status');
        Http::assertNothingSent();
    }

    public function test_admin_audit_masks_names_and_redacts_notes(): void
    {
        foreach (['admin', 'administrator'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->get(route('admin.audit-logs'))->assertOk()->assertSee('J*** D**')->assertSee('[REDACTED]')->assertDontSee('John Doe')->assertDontSee('SECRET-CLINICAL-NOTE')
                ->assertViewHas('encounters', fn ($rows) => $rows->first()->private_notes === '[REDACTED]' && ! is_numeric($rows->first()->id));
        }
        $this->patient->update(['name' => 'Lim Kim Xian']);
        $this->get(route('admin.audit-logs'))->assertSee('L** K** X***');
        $this->get(route('admin.audit-logs', ['doctor' => 'NONEXISTENT']))->assertDontSee('L** K** X***');
    }

    public function test_role_boundaries_and_public_issue_route(): void
    {
        foreach ([$this->patient, $this->doctor] as $user) {
            $this->actingAs($user)->get(route('admin.audit-logs'))->assertForbidden();
        }
        $this->actingAs($this->doctor)->get(route('patient.records.index'))->assertForbidden();
        foreach (['admin', 'staff'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->get(route('encounters.create'))->assertForbidden();
        }
        $this->app['auth']->forgetGuards();
        $this->postJson('/api/v1/prescriptions/1/issue')->assertNotFound();
    }

    public function test_invalid_patient_and_medication_are_rejected(): void
    {
        $this->actingAs($this->doctor)->post(route('encounters.store'), $this->clinicalData() + ['patient_id' => $this->doctor->id])->assertSessionHasErrors('patient_id');
        $this->post(route('prescriptions.store'), array_replace($this->prescriptionData(), ['medication_id' => 999999, 'clinical_encounter_id' => $this->encounter->id]))->assertSessionHasErrors('medication_id');
    }
}
