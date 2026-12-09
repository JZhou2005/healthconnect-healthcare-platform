<?php

namespace App\Http\Controllers;

use App\Models\ClinicalEncounter;
use App\Models\User;
use App\Services\EhrPrivacyService;
use App\Strategies\AdminAuditStrategy;
use App\Strategies\DoctorAccessStrategy;
use App\Strategies\PatientAccessStrategy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class ClinicalEncounterController extends Controller
{
    public function __construct(protected EhrPrivacyService $privacyService) {}

    private function doctorAccess(?ClinicalEncounter $encounter = null, bool $allowAdmin = false): void
    {
        $role = Auth::user()?->role;

        // Allow Admin / Administrator roles to bypass doctor checks when permitted
        if ($allowAdmin && in_array($role, ['admin', 'administrator'], true)) {
            return;
        }

        abort_unless($role === 'doctor', 403);

        if ($encounter) {
            abort_unless((int) $encounter->doctor_id === (int) Auth::id(), 403);
        }
    }

    public function index()
    {
        $this->doctorAccess(allowAdmin: true);

        $query = ClinicalEncounter::with(['patient', 'doctor']);

        // Doctors see only their own encounters; Admins see all encounters
        if (Auth::user()?->role === 'doctor') {
            $query->where('doctor_id', Auth::id());
        }

        $encounters = $query->latest('encounter_date')->paginate(10);

        return view('encounters.index', compact('encounters'));
    }

    public function create(Request $request)
    {
        $this->doctorAccess(allowAdmin: true);
        $patients = User::where('role', 'patient')->orderBy('name')->get();
        $selectedPatientId = $request->query('patient_id');

        return view('encounters.create', compact('patients', 'selectedPatientId'));
    }

    private function clinicalRules(): array
    {
        return [
            'symptoms' => ['required', 'string', 'max:10000'],
            'vitals' => ['required', 'string', 'max:255'],
            'diagnosis' => ['required', 'string', 'max:10000'],
            'private_notes' => ['nullable', 'string', 'max:10000'],
            'encounter_date' => ['required', 'date'],
        ];
    }

    public function store(Request $request)
    {
        $this->doctorAccess(allowAdmin: true);
        $data = $request->validate($this->clinicalRules() + [
            'patient_id' => ['required', Rule::exists('users', 'id')->where('role', 'patient')],
        ]);
        $data['doctor_id'] = Auth::id();
        $encounter = ClinicalEncounter::create($data);

        return redirect()->route('encounters.show', $encounter)->with('success', 'Consultation recorded.');
    }

    public function show(ClinicalEncounter $encounter)
    {
        $this->doctorAccess($encounter, allowAdmin: true);
        $encounter->load(['patient', 'doctor', 'prescriptions']);

        // Use AdminAuditStrategy for admins and DoctorAccessStrategy for doctors
        $strategy = in_array(Auth::user()?->role, ['admin', 'administrator'], true)
            ? new AdminAuditStrategy
            : new DoctorAccessStrategy;

        $data = $this->privacyService->setStrategy($strategy)->processRecord($encounter);
        $encounter = (object) ($data + ['patient' => $encounter->patient, 'doctor' => $encounter->doctor, 'prescriptions' => $encounter->prescriptions]);

        return view('encounters.show', compact('encounter'));
    }

    public function edit(ClinicalEncounter $encounter)
    {
        $this->doctorAccess($encounter, allowAdmin: true);

        return view('encounters.edit', compact('encounter'));
    }

    public function update(Request $request, ClinicalEncounter $encounter)
    {
        $this->doctorAccess($encounter, allowAdmin: true);
        $encounter->update($request->validate($this->clinicalRules()));

        return redirect()->route('encounters.show', $encounter)->with('success', 'Consultation updated.');
    }

    private function filter(Builder $query, Request $request): Builder
    {
        $filters = $request->validate([
            'doctor' => ['nullable', 'string', 'max:255'],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => array_merge(['nullable', 'date_format:Y-m-d'], $request->filled('from') ? ['after_or_equal:from'] : []),
        ]);

        return $query->when($filters['doctor'] ?? null, fn ($q, $name) => $q->whereHas('doctor', fn ($d) => $d->where('name', 'like', '%'.$name.'%')))
            ->when($filters['from'] ?? null, fn ($q, $date) => $q->whereDate('encounter_date', '>=', $date))
            ->when($filters['to'] ?? null, fn ($q, $date) => $q->whereDate('encounter_date', '<=', $date));
    }

    private function patientRecord(ClinicalEncounter $encounter): object
    {
        $data = $this->privacyService->setStrategy(new PatientAccessStrategy)->processRecord($encounter);

        // Only explicitly formatted data enters the view; never pass the clinical model.
        return (object) ($data + ['doctor_name' => $encounter->doctor?->name, 'prescriptions' => $encounter->prescriptions]);
    }

    public function patientEhrIndex(Request $request)
    {
        abort_unless(Auth::user()?->role === 'patient', 403);
        $query = ClinicalEncounter::where('patient_id', Auth::id())->with([
            'patient', 'doctor', 'prescriptions' => fn ($q) => $q->whereIn('status', ['AUTHORIZED', 'ISSUED']),
        ]);
        $encounters = $this->filter($query, $request)->latest('encounter_date')->paginate(10)->withQueryString();
        $encounters->through(fn ($record) => $this->patientRecord($record));

        return view('patient.ehr_view', compact('encounters'));
    }

    public function patientEhrShow(ClinicalEncounter $encounter)
    {
        abort_unless(Auth::user()?->role === 'patient' && (int) $encounter->patient_id === (int) Auth::id(), 403);
        $encounter->load(['patient', 'doctor', 'prescriptions' => fn ($q) => $q->whereIn('status', ['AUTHORIZED', 'ISSUED'])]);
        $encounter = $this->patientRecord($encounter);

        return view('patient.ehr_show', compact('encounter'));
    }

    public function adminAuditIndex(Request $request)
    {
        abort_unless(in_array(Auth::user()?->role, ['admin', 'administrator'], true), 403);
        $query = ClinicalEncounter::with(['patient', 'doctor'])->withCount('prescriptions');
        $encounters = $this->filter($query, $request)->latest('encounter_date')->paginate(15)->withQueryString();
        $encounters->through(function ($record) {
            $data = $this->privacyService->setStrategy(new AdminAuditStrategy)->processRecord($record);

            return (object) ($data + ['doctor_name' => $record->doctor?->name, 'prescriptions_count' => $record->prescriptions_count]);
        });

        return view('admin.audit_log', compact('encounters'));
    }
}