<?php

namespace App\Http\Controllers;

use App\Models\ClinicalEncounter;
use App\Models\Medication;
use App\Models\PrescriptionOrder;
use App\Services\NotificationClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PrescriptionOrderController extends Controller
{
    public function __construct(protected NotificationClient $notificationClient) {}

    private function authorizeEncounter(ClinicalEncounter $encounter): void
    {
        abort_unless(Auth::user()?->role === 'doctor' && (int) $encounter->doctor_id === (int) Auth::id(), 403);
    }

    public function create(Request $request)
    {
        $encounter = ClinicalEncounter::with('patient')->findOrFail($request->integer('encounter_id'));
        $this->authorizeEncounter($encounter);
        $medications = Medication::orderBy('name')->get();

        return view('prescriptions.create', compact('encounter', 'medications'));
    }

    private function contents(Request $request): array
    {
        $data = $request->validate([
            'medication_id' => ['required', 'integer', 'exists:medications,id'],
            'dosage' => ['required', 'string', 'max:100'],
            'frequency' => ['required', 'string', 'max:100'],
            'duration' => ['required', 'string', 'max:100'],
            'instructions' => ['nullable', 'string', 'max:10000'],
        ]);
        $data['medication_name'] = Medication::findOrFail($data['medication_id'])->name;

        return $data;
    }

    public function store(Request $request)
    {
        $request->validate(['clinical_encounter_id' => ['required', 'integer', 'exists:clinical_encounters,id']]);
        $encounter = ClinicalEncounter::findOrFail($request->integer('clinical_encounter_id'));
        $this->authorizeEncounter($encounter);
        $data = $this->contents($request);
        $encounter->prescriptions()->create($data + ['status' => 'DRAFT']);

        return redirect()->route('encounters.show', $encounter)->with('success', 'Prescription saved as DRAFT.');
    }

    public function edit(PrescriptionOrder $prescription)
    {
        $encounter = $prescription->clinicalEncounter;
        $this->authorizeEncounter($encounter);
        abort_unless($prescription->status === 'DRAFT', 403, 'Only draft prescriptions can be edited.');
        $medications = Medication::orderBy('name')->get();

        return view('prescriptions.edit', compact('prescription', 'encounter', 'medications'));
    }

    public function update(Request $request, PrescriptionOrder $prescription)
    {
        $this->authorizeEncounter($prescription->clinicalEncounter);
        abort_unless($prescription->status === 'DRAFT', 403);
        $data = $this->contents($request);
        DB::transaction(function () use ($prescription, $data) {
            $locked = PrescriptionOrder::lockForUpdate()->findOrFail($prescription->id);
            $this->authorizeEncounter($locked->clinicalEncounter);
            abort_unless($locked->status === 'DRAFT', 403);
            $locked->update($data);
        });

        return redirect()->route('encounters.show', $prescription->clinical_encounter_id)->with('success', 'Draft prescription updated.');
    }

    public function updateStatus(Request $request, PrescriptionOrder $prescription)
    {
        $this->authorizeEncounter($prescription->clinicalEncounter);
        $data = $request->validate(['status' => ['required', 'in:AUTHORIZED,ISSUED']]);
        $issued = DB::transaction(function () use ($prescription, $data) {
            $locked = PrescriptionOrder::lockForUpdate()->findOrFail($prescription->id);
            $this->authorizeEncounter($locked->clinicalEncounter);
            if ($locked->status === $data['status']) {
                return false;
            }
            $valid = ($locked->status === 'DRAFT' && $data['status'] === 'AUTHORIZED')
                || ($locked->status === 'AUTHORIZED' && $data['status'] === 'ISSUED');
            if (! $valid) {
                throw ValidationException::withMessages(['status' => 'Authorize a draft before issuing. Issued prescriptions cannot be changed.']);
            }
            if ($data['status'] === 'ISSUED') {
                $medication = Medication::whereKey($locked->medication_id)->lockForUpdate()->first();
                if (! $medication || $medication->stock_quantity <= 0) {
                    throw ValidationException::withMessages(['status' => 'Medication is unavailable or out of stock. Prescription was not issued.']);
                }
                $medication->decrement('stock_quantity');
            }
            $locked->update(['status' => $data['status']]);

            return $data['status'] === 'ISSUED';
        }, 3);
        if ($issued) {
            $this->notificationClient->notifyPrescriptionIssued($prescription->id, $prescription->clinicalEncounter->patient_id, $prescription->medication_name);
        }

        return redirect()->route('encounters.show', $prescription->clinical_encounter_id)
            ->with('success', $issued ? 'Prescription issued; one stock unit deducted.' : 'Prescription status: '.$data['status'].'. No stock deducted.');
    }
}
