<?php

namespace App\Http\Controllers;

use App\Models\ClinicalEncounter;
use App\Models\Medication;
use App\Models\PrescriptionOrder;
use Illuminate\Http\Request;

class PrescriptionOrderController extends Controller
{
    /**
     * Show form to write a new prescription for a specific clinical encounter.
     */
    public function create(Request $request)
    {
        $encounterId = $request->query('encounter_id');
        $encounter = ClinicalEncounter::with(['patient', 'doctor'])->findOrFail($encounterId);

        // Fetch all available medications with stock > 0
        $medications = Medication::where('stock_quantity', '>', 0)->get();

        return view('prescriptions.create', compact('encounter', 'medications'));
    }

    /**
     * Store a newly created prescription order in the database.
     */
    public function store(Request $request)
    {
        // 1. Secure Input Validation
        $validated = $request->validate([
            'clinical_encounter_id' => 'required|exists:clinical_encounters,id',
            'medication_name'       => 'required|string|max:255',
            'dosage'                => 'required|string|max:100',
            'frequency'             => 'required|string|max:100',
            'duration'              => 'required|string|max:100',
            'instructions'          => 'nullable|string',
            'status'                => 'required|in:DRAFT,AUTHORIZED,ISSUED',
        ]);

        // Map encounter_id to support database column schema
        $validated['encounter_id'] = $validated['clinical_encounter_id'];

        // 2. Save Prescription Order
        $prescription = PrescriptionOrder::create($validated);

        // 3. Deduct Medication Stock if issued immediately
        if ($validated['status'] === 'ISSUED') {
            $medication = Medication::where('name', $validated['medication_name'])->first();
            if ($medication && $medication->stock_quantity > 0) {
                $medication->decrement('stock_quantity', 1);
            }
        }

        return redirect()->route('encounters.show', $validated['clinical_encounter_id'])
            ->with('success', 'Digital prescription order created successfully!');
    }

    /**
     * Update prescription status and deduct stock when ISSUED.
     */
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => 'required|in:DRAFT,AUTHORIZED,ISSUED',
        ]);

        $prescription = PrescriptionOrder::findOrFail($id);
        
        // Deduct stock if transitioning to ISSUED
        if ($prescription->status !== 'ISSUED' && $request->status === 'ISSUED') {
            $medication = Medication::where('name', $prescription->medication_name)->first();
            if ($medication && $medication->stock_quantity > 0) {
                $medication->decrement('stock_quantity', 1);
            }
        }

        $prescription->update(['status' => $request->status]);

        return redirect()->back()->with('success', "Prescription status updated to {$request->status} and inventory updated!");
    }

    /**
     * Web Service API Endpoint for external integration.
     */
    public function issueApi(Request $request, $id)
    {
        $prescription = PrescriptionOrder::with('clinicalEncounter.patient')->find($id);

        if (!$prescription) {
            return response()->json([
                'requestId' => 'REQ-' . date('YmdHis') . '-' . rand(1000, 9999),
                'timestamp' => date('c'),
                'status'    => 'ERROR',
                'message'   => 'Prescription order not found.',
                'data'      => null
            ], 404);
        }

        // Deduct stock
        if ($prescription->status !== 'ISSUED') {
            $medication = Medication::where('name', $prescription->medication_name)->first();
            if ($medication && $medication->stock_quantity > 0) {
                $medication->decrement('stock_quantity', 1);
            }
        }

        $prescription->update(['status' => 'ISSUED']);

        return response()->json([
            'requestId' => 'REQ-' . date('YmdHis') . '-' . rand(1000, 9999),
            'timestamp' => date('c'),
            'status'    => 'SUCCESS',
            'message'   => 'Prescription successfully authorized, issued, and stock updated.',
            'data'      => [
                'prescription_id' => $prescription->id,
                'patient_id'       => $prescription->clinicalEncounter->patient_id,
                'medication'      => $prescription->medication_name,
                'status'          => $prescription->status
            ]
        ], 200);
    }
}