<?php

namespace App\Http\Controllers;

use App\Models\ClinicalEncounter;
use Illuminate\Http\Request;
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
}