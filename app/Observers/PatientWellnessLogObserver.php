<?php

namespace App\Observers;

use App\Models\HealthTarget;
use App\Models\PatientWellnessLog;

class PatientWellnessLogObserver
{
    /**
     * Recalculate daily goals whenever today's wellness entry is saved.
     */
    public function saved(PatientWellnessLog $wellnessLog): void
    {
        if (! $wellnessLog->log_date->isToday()) {
            return;
        }

        HealthTarget::query()
            ->where('user_id', $wellnessLog->user_id)
            ->where('frequency', 'daily')
            ->whereIn('status', ['unstarted', 'active'])
            ->get()
            ->each(function (HealthTarget $target) use ($wellnessLog) {
                $progress = match ($target->target_category ?? $target->target_type) {
                    'steps' => $wellnessLog->step_count,
                    'hydration' => $wellnessLog->hydration_volume_ml ?? $wellnessLog->hydration_ml,
                    'sleep' => $wellnessLog->sleep_hours,
                    default => null,
                };

                if ($progress === null) {
                    return;
                }

                $target->current_value = $progress;
                $target->status = (float) $progress >= (float) $target->target_value
                    ? 'completed'
                    : 'active';
                $target->save();
            });
    }
}
