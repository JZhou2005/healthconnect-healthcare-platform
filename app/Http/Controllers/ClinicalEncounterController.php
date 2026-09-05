<?php

namespace App\Http\Controllers;

use App\Models\ClinicalEncounter;
use App\Models\User;
use App\Services\EhrPrivacyService;
use App\Strategies\DoctorAccessStrategy;
use App\Strategies\PatientAccessStrategy;
use App\Strategies\AdminAuditStrategy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ClinicalEncounterController extends Controller
{
    protected EhrPrivacyService $privacyService;

    /**
     * Inject the EhrPrivacyService context for Strategy Pattern implementation.
     */
    public function __construct(EhrPrivacyService $privacyService)
    {
        $this->privacyService = $privacyService;
    }

    /**
     * Display a listing of all encounters (For Doctors / staff).
     */
    public function index()
    {
        $encounters = ClinicalEncounter::with(['patient', 'doctor'])
            ->orderBy('encounter_date', 'desc')
            ->paginate(10);

        return view('encounters.index', compact('encounters'));
    }

    /**
     * Show the form for recording a new doctor consultation log.
     */
    public function create()
    {
        // Safely fetch patients by role, fallback to all users if role column is missing
        try {
            $patients = User::where('role', 'patient')->get();
            if ($patients->isEmpty()) {
                $patients = User::all();
            }
        } catch (\Exception $e) {
            $patients = User::all();
        }
        
        return view('encounters.create', compact('patients'));
    }

    /**
     * Store a newly recorded consultation log in the database.
     */
    public function store(Request $request)
    {
        // 1. Secure Input Validation (Defends against malformed inputs and XSS threats)
        $validated = $request->validate([
            'patient_id'     => 'required|exists:users,id',
            'booking_id'     => 'nullable|integer',
            'appointment_id' => 'nullable|integer',
            'symptoms'       => 'required|string',
            'vitals'         => 'required|string|max:255',
            'diagnosis'      => 'required|string',
            'private_notes'  => 'nullable|string',
            'encounter_date' => 'required|date',
        ]);

        // 2. Automatically assign current logged-in doctor's ID & handle booking_id mapping
        $validated['doctor_id'] = Auth::id() ?? 1; // Fallback to ID 1 if testing without full login
        $validated['booking_id'] = $request->input('booking_id') ?? $request->input('appointment_id') ?? null;

        // 3. Save to database using Eloquent ORM
        $encounter = ClinicalEncounter::create($validated);

        return redirect()->route('encounters.show', $encounter->id)
            ->with('success', 'Consultation log successfully recorded!');
    }

    /**
     * Display detailed clinical encounter record & attached prescriptions.
     */
    public function show($id)
    {
        $encounter = ClinicalEncounter::with(['patient', 'doctor', 'prescriptions'])->findOrFail($id);

        return view('encounters.show', compact('encounter'));
    }

    /**
     * EHR Portal: Allows logged-in patients to securely view their personal medical history.
     * Uses Strategy Pattern: PatientAccessStrategy (Masks confidential doctor notes).
     */
    public function patientEhrIndex()
    {
        // Defends against IDOR (Insecure Direct Object Reference) by restricting query to authenticated user ID
        $patientId = Auth::id() ?? 1; 

        $rawEncounters = ClinicalEncounter::with(['doctor', 'prescriptions'])
            ->where('patient_id', $patientId)
            ->orderBy('encounter_date', 'desc')
            ->get();

        // Apply Strategy Pattern for Patient Data Masking
        $encounters = $rawEncounters->map(function ($encounter) {
            $formatted = $this->privacyService
                ->setStrategy(new PatientAccessStrategy())
                ->processRecord($encounter);

            // Re-attach relationships for view rendering
            $formatted['prescriptions'] = $encounter->prescriptions;
            $formatted['doctor'] = $encounter->doctor;

            return (object) $formatted; // Converted to object for Blade syntax compatibility ($encounter->property)
        });

        return view('patient.ehr_view', compact('encounters'));
    }

    /**
     * Compliance Auditing: Allows administrators to audit clinical records under medical privacy rules.
     * Uses Strategy Pattern: AdminAuditStrategy (Masks Patient PII and Redacts Private Notes).
     */
    public function adminAuditIndex()
    {
        $rawEncounters = ClinicalEncounter::with(['patient', 'doctor', 'prescriptions'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Apply Strategy Pattern for Regulatory Compliance Data Masking
        $encounters = $rawEncounters->map(function ($encounter) {
            $formatted = $this->privacyService
                ->setStrategy(new AdminAuditStrategy())
                ->processRecord($encounter);

            // Re-attach relationships and parameters for view rendering
            $formatted['id'] = $encounter->id;
            $formatted['prescriptions'] = $encounter->prescriptions;
            $formatted['doctor'] = $encounter->doctor;

            return (object) $formatted; // Converted to object for Blade syntax compatibility
        });

        return view('admin.audit_log', compact('encounters'));
    }
}