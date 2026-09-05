<?php

namespace App\Http\Controllers;

use App\Models\HealthTarget;
use App\Models\PatientWellnessLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class HealthTargetController extends Controller
{
    public function index(Request $request): View
    {
        $targets = HealthTarget::query()
            ->where('user_id', $request->user()->id)
            ->latest('created_at')
            ->get();

        $targets->each->refreshStatus();

        return view('patient.targets.index', compact('targets'));
    }

    public function create(): View
    {
        return view('patient.targets.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateGoal($request);

        if ($this->hasActiveGoal($request, $validated['target_category'])) {
            return back()->withInput()->with('error', 'You already have an active goal in this category.');
        }

        $target = new HealthTarget($this->goalData($validated));
        $target->user_id = $request->user()->id;
        $target->patient_id = $request->user()->patient?->id ?? $request->user()->id;
        $target->current_value = $this->todayProgress($request, $validated['target_category']);
        $target->start_date = today();
        $target->end_date = today()->addYear();
        $target->status = 'active';
        $target->status = $target->calculatedStatus();
        $target->save();

        return redirect()
            ->route('patient.targets.index')
            ->with('success', 'Your daily goal has been created successfully.');
    }

    public function show(Request $request, HealthTarget $healthTarget): View
    {
        $this->ensureOwner($request, $healthTarget);
        $healthTarget->refreshStatus();

        return view('patient.targets.show', compact('healthTarget'));
    }

    public function edit(Request $request, HealthTarget $healthTarget): View|RedirectResponse
    {
        $this->ensureOwner($request, $healthTarget);

        if ($healthTarget->status === 'cancelled') {
            return redirect()->route('patient.targets.show', $healthTarget)->with('error', 'A cancelled goal cannot be edited.');
        }

        return view('patient.targets.edit', compact('healthTarget'));
    }

    public function update(Request $request, HealthTarget $healthTarget): RedirectResponse
    {
        $this->ensureOwner($request, $healthTarget);
        $validated = $this->validateGoal($request);

        if ($this->hasActiveGoal($request, $validated['target_category'], $healthTarget)) {
            return back()->withInput()->with('error', 'You already have another active goal in this category.');
        }

        $healthTarget->fill($this->goalData($validated));
        $healthTarget->current_value = $this->todayProgress($request, $validated['target_category']);
        $healthTarget->status = 'active';
        $healthTarget->status = $healthTarget->calculatedStatus();
        $healthTarget->save();

        return redirect()
            ->route('patient.targets.show', $healthTarget)
            ->with('success', 'Daily wellness goal updated successfully.');
    }

    public function cancel(Request $request, HealthTarget $healthTarget): RedirectResponse
    {
        $this->ensureOwner($request, $healthTarget);

        if ($healthTarget->status === 'cancelled') {
            return back()->with('info', 'This goal is already cancelled.');
        }

        $healthTarget->update(['status' => 'cancelled']);

        return back()->with('success', 'Daily wellness goal cancelled.');
    }

    private function validateGoal(Request $request): array
    {
        return $request->validate([
            'target_category' => ['required', Rule::in(['steps', 'hydration', 'sleep'])],
            'target_steps' => [
                Rule::excludeIf($request->input('target_category') !== 'steps'),
                'required',
                'integer',
                'min:100',
                'max:200000',
            ],
            'bottle_size_ml' => [
                Rule::excludeIf($request->input('target_category') !== 'hydration'),
                'required',
                Rule::in(['250', '500', '750', '1000', 'custom']),
            ],
            'custom_bottle_size_ml' => [
                Rule::excludeIf(
                    $request->input('target_category') !== 'hydration'
                    || $request->input('bottle_size_ml') !== 'custom'
                ),
                'required',
                'integer',
                'min:50',
                'max:5000',
            ],
            'daily_bottle_count' => [
                Rule::excludeIf($request->input('target_category') !== 'hydration'),
                'required',
                'integer',
                'min:1',
                'max:30',
            ],
            'target_sleep_hours' => [
                Rule::excludeIf($request->input('target_category') !== 'sleep'),
                'required',
                'numeric',
                'min:1',
                'max:24',
            ],
        ]);
    }

    private function goalData(array $validated): array
    {
        $category = $validated['target_category'];

        if ($category === 'steps') {
            $value = (int) $validated['target_steps'];
            $title = 'Walking';
            $unit = 'steps/day';
        } elseif ($category === 'hydration') {
            $bottleSize = $validated['bottle_size_ml'] === 'custom'
                ? (int) $validated['custom_bottle_size_ml']
                : (int) $validated['bottle_size_ml'];
            $value = $bottleSize * (int) $validated['daily_bottle_count'];
            $title = 'Drink More Water';
            $unit = 'ml/day';
        } else {
            $value = (float) $validated['target_sleep_hours'];
            $title = 'Improve Sleep';
            $unit = 'hours/day';
        }

        return [
            'target_title' => $title,
            'target_description' => 'A simple daily wellness goal.',
            'target_category' => $category,
            'target_type' => $category,
            'target_value' => $value,
            'unit' => $unit,
            'frequency' => 'daily',
        ];
    }

    private function todayProgress(Request $request, string $category): float|int
    {
        $log = PatientWellnessLog::query()
            ->where('user_id', $request->user()->id)
            ->whereDate('log_date', today())
            ->first();

        if (! $log) {
            return 0;
        }

        return match ($category) {
            'steps' => $log->step_count ?? 0,
            'hydration' => $log->hydration_volume_ml ?? $log->hydration_ml ?? 0,
            'sleep' => $log->sleep_hours ?? 0,
        };
    }

    private function hasActiveGoal(Request $request, string $category, ?HealthTarget $except = null): bool
    {
        return HealthTarget::query()
            ->where('user_id', $request->user()->id)
            ->where('target_category', $category)
            ->whereIn('status', ['unstarted', 'active'])
            ->when($except, fn ($query) => $query->where($except->getKeyName(), '!=', $except->getKey()))
            ->exists();
    }

    private function ensureOwner(Request $request, HealthTarget $healthTarget): void
    {
        abort_unless($healthTarget->user_id === $request->user()->id, 403);
    }
}