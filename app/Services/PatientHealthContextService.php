<?php

namespace App\Services;

use App\Models\ClinicalEncounter;
use App\Models\HealthTarget;
use App\Models\HealthcarePackage;
use App\Models\PatientWellnessLog;
use App\Models\Queue;
use App\Models\User;
use App\Models\UserPackage;
use Illuminate\Support\Facades\Schema;

/**
 * Builds the small, read-only health summary shared by the Member 4 API and
 * the Member 3 doctor page.  Keeping this in one service prevents either
 * module from copying wellness, target, or package data into new tables.
 */
class PatientHealthContextService
{
    /**
     * A doctor may view a patient when an existing clinical encounter or
     * queue record links both users.  Role checks are kept here as a second
     * safety net for callers that do not pass through HTTP middleware.
     */
    public function canDoctorAccessPatient(?User $doctor, User $patient): bool
    {
        if (! $doctor || $doctor->role !== 'doctor' || $patient->role !== 'patient') {
            return false;
        }

        $hasEncounterLink = Schema::hasTable('clinical_encounters')
            && ClinicalEncounter::query()
                ->where('doctor_id', $doctor->getKey())
                ->where('patient_id', $patient->getKey())
                ->exists();

        $hasQueueLink = Schema::hasTable('queues')
            && Queue::query()
                ->where('doctor_id', $doctor->getKey())
                ->where('patient_id', $patient->getKey())
                ->whereIn('status', ['waiting', 'arrived', 'in_consultation', 'completed'])
                ->exists();

        return $hasEncounterLink || $hasQueueLink;
    }

    /**
     * Return only consultation context fields; never return credentials,
     * notifications, clinical records, or administrative package columns.
     */
    public function build(User $patient): array
    {
        $today = today();

        $activePackages = UserPackage::query()
            ->with(['healthcarePackage' => fn ($query) => $query->where('status', 'active')])
            ->where('patient_id', $patient->getKey())
            ->where('status', 'active')
            ->where(function ($query) use ($today) {
                $query->whereNull('start_date')->orWhereDate('start_date', '<=', $today);
            })
            ->where(function ($query) use ($today) {
                $query->whereNull('end_date')->orWhereDate('end_date', '>=', $today);
            })
            ->get()
            ->filter(fn (UserPackage $registration) => $registration->healthcarePackage instanceof HealthcarePackage)
            ->values()
            ->map(fn (UserPackage $registration): array => [
                'id' => $registration->healthcarePackage->getKey(),
                'name' => $registration->healthcarePackage->package_name,
                'status' => 'active',
                'startDate' => $registration->start_date?->toDateString(),
                'endDate' => $registration->end_date?->toDateString(),
            ])
            ->all();

        $dailyTargets = HealthTarget::query()
            ->where('user_id', $patient->getKey())
            ->where('frequency', 'daily')
            ->whereNotIn('status', ['cancelled', 'failed'])
            ->latest('created_at')
            ->get()
            ->map(fn (HealthTarget $target): array => $this->targetSummary($target))
            ->values()
            ->all();

        $recentWellness = PatientWellnessLog::query()
            ->where('user_id', $patient->getKey())
            ->latest('log_date')
            ->latest('created_at')
            ->limit(7)
            ->get()
            ->map(fn (PatientWellnessLog $log): array => [
                'date' => $log->log_date?->toDateString(),
                'steps' => $log->step_count,
                'hydrationMl' => $log->hydration_volume_ml ?? $log->hydration_ml,
                'sleepHours' => $log->sleep_hours,
                'exerciseMinutes' => $log->exercise_minutes,
                'exerciseType' => $log->exercise_type,
                'weightKg' => $log->weight_kg,
                'bloodGlucoseLevel' => $log->blood_glucose_level,
                'moodNote' => $log->mood_note,
            ])
            ->values()
            ->all();

        return [
            'patient' => [
                'id' => $patient->getKey(),
                'name' => $patient->name,
            ],
            'activePackages' => $activePackages,
            'dailyTargets' => $dailyTargets,
            'recentWellness' => $recentWellness,
        ];
    }

    private function targetSummary(HealthTarget $target): array
    {
        $status = $target->status;

        // Use the model's existing date/progress rules without writing to the
        // database while a doctor is only viewing context.
        if ($target->start_date && $target->end_date) {
            $status = $target->calculatedStatus();
        }

        $status = match ($status) {
            'achieved', 'completed' => 'completed',
            'active' => 'in_progress',
            'unstarted' => 'not_started',
            'failed' => 'missed',
            'cancelled' => 'cancelled',
            default => (string) $status,
        };

        return [
            'name' => $target->displayCategory(),
            'goal' => $target->displayCategory(),
            'targetValue' => $this->numberValue($target->target_value),
            'currentValue' => $this->numberValue($target->current_value),
            'targetDisplay' => $target->displayValue($target->target_value),
            'currentDisplay' => $target->displayValue($target->current_value),
            'unit' => $target->unit,
            'frequency' => $target->frequency,
            'status' => $status,
            'startDate' => $target->start_date?->toDateString(),
            'endDate' => $target->end_date?->toDateString(),
            'progressPercentage' => $target->progressPercentage(),
        ];
    }

    private function numberValue(mixed $value): int|float|null
    {
        if ($value === null) {
            return null;
        }

        $number = (float) $value;

        return fmod($number, 1.0) === 0.0 ? (int) $number : $number;
    }
}
