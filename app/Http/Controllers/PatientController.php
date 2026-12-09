<?php

namespace App\Http\Controllers;

use App\Models\ClinicalEncounter;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class PatientController extends Controller
{
    /**
     * Display the authenticated patient's Electronic Health Records (EHR).
     */
    public function ehr()
    {
        // Fetch clinical records belonging to the logged-in patient
        $encounters = ClinicalEncounter::with(['doctor', 'prescriptions'])
            ->where('patient_id', Auth::id())
            ->latest()
            ->get();

        return view('patient.ehr', compact('encounters'));
    }

    /**
     * Display the specified patient profile for doctor view.
     */
    public function show($id)
    {
        // Fetch patient record
        $patient = User::where('role', 'patient')->findOrFail($id);

        // Fetch clinical encounters along with relationships
        $encounters = ClinicalEncounter::with(['doctor', 'prescriptions'])
            ->where('patient_id', $id)
            ->orderBy('encounter_date', 'desc')
            ->get();

        $wellnessLogs = $patient->wellnessLogs()
            ->orderBy('log_date', 'desc')
            ->take(10)
            ->get();

        $healthTargets = $patient->healthTargets()
            ->latest('created_at')
            ->get();

        return view('patient.profile', compact('patient', 'encounters', 'wellnessLogs', 'healthTargets'));
    }
}
