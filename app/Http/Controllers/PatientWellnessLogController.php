<?php

namespace App\Http\Controllers;

use App\Models\PatientWellnessLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PatientWellnessLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = PatientWellnessLog::query()
            ->where('user_id', $request->user()->id)
            ->latest('log_date')
            ->paginate(10);

        $recentLogs = PatientWellnessLog::query()
            ->where('user_id', $request->user()->id)
            ->whereDate('log_date', '>=', now()->subDays(6)->toDateString())
            ->get();

        $summary = [
            'steps' => (int) $recentLogs->sum('step_count'),
            'hydration' => (int) $recentLogs->sum('hydration_volume_ml'),
            'sleep' => round((float) $recentLogs->avg('sleep_hours'), 1),
            'exercise' => (int) $recentLogs->sum('exercise_minutes'),
        ];

        return view('patient.wellness.index', compact('logs', 'summary'));
    }

    public function create(): View
    {
        return view('patient.wellness.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->wellnessData($request);

        PatientWellnessLog::create($validated + [
            'user_id' => $request->user()->id,
            'patient_id' => $request->user()->patient?->id ?? $request->user()->id,
        ]);

        return redirect()
            ->route('patient.wellness.index')
            ->with('success', 'Daily wellness log added successfully.');
    }

    public function edit(Request $request, PatientWellnessLog $patientWellnessLog): View
    {
        $this->ensureOwner($request, $patientWellnessLog);

        return view('patient.wellness.edit', compact('patientWellnessLog'));
    }

    public function update(Request $request, PatientWellnessLog $patientWellnessLog): RedirectResponse
    {
        $this->ensureOwner($request, $patientWellnessLog);
        $patientWellnessLog->update($this->wellnessData($request, $patientWellnessLog));

        return redirect()
            ->route('patient.wellness.index')
            ->with('success', 'Wellness log updated successfully.');
    }

    public function destroy(Request $request, PatientWellnessLog $patientWellnessLog): RedirectResponse
    {
        $this->ensureOwner($request, $patientWellnessLog);
        $patientWellnessLog->delete();

        return redirect()
            ->route('patient.wellness.index')
            ->with('success', 'Wellness log deleted successfully.');
    }

    private function validateLog(Request $request, ?PatientWellnessLog $wellnessLog = null): array
    {
        return $request->validate([
            'log_date' => [
                'required',
                'date',
                'before_or_equal:today',
                Rule::unique('patient_wellness_logs', 'log_date')
                    ->where(fn ($query) => $query->where('user_id', $request->user()->id))
                    ->ignore($wellnessLog?->id),
            ],
            'bottle_size_ml' => ['nullable', Rule::in(['250', '500', '750', '1000', 'custom'])],
            'custom_bottle_size_ml' => ['nullable', 'required_if:bottle_size_ml,custom', 'integer', 'min:50', 'max:5000'],
            'bottle_count' => ['nullable', 'integer', 'min:0', 'max:50'],
            'step_count' => ['nullable', 'integer', 'min:0', 'max:200000'],
            'sleep_hours' => ['nullable', 'numeric', 'min:0', 'max:24'],
            'weight_kg' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'blood_glucose_level' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'mood_note' => ['nullable', 'string', 'max:200'],
            'exercise_minutes' => ['nullable', 'integer', 'min:0', 'max:1440'],
            'exercise_type' => ['nullable', 'string', 'max:50'],
        ]);
    }

    private function wellnessData(Request $request, ?PatientWellnessLog $wellnessLog = null): array
    {
        $validated = $this->validateLog($request, $wellnessLog);
        $hydration = null;

        if (! empty($validated['bottle_count'])) {
            $bottleSize = ($validated['bottle_size_ml'] ?? '500') === 'custom'
                ? (int) $validated['custom_bottle_size_ml']
                : (int) ($validated['bottle_size_ml'] ?? 500);
            $hydration = $bottleSize * (int) $validated['bottle_count'];
        }

        unset(
            $validated['bottle_size_ml'],
            $validated['custom_bottle_size_ml'],
            $validated['bottle_count'],
        );

        return $validated + [
            'hydration_volume_ml' => $hydration,
            'hydration_ml' => $hydration,
        ];
    }

    private function ensureOwner(Request $request, PatientWellnessLog $wellnessLog): void
    {
        abort_unless($wellnessLog->user_id === $request->user()->id, 403);
    }
}