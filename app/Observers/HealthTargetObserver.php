<?php

namespace App\Observers;

use App\Models\HealthTarget;
use App\Notifications\DashboardNotification;

class HealthTargetObserver
{
    public function created(HealthTarget $healthTarget): void
    {
        if (in_array($healthTarget->status, ['achieved', 'completed'], true)) {
            $this->sendStatusNotification($healthTarget);

            return;
        }

        $healthTarget->patient?->notify(new DashboardNotification(
            'Daily wellness goal created',
            "Your goal '{$healthTarget->target_title}' is ready. Add today's wellness log to track it.",
            'target_progress_update',
        ));
    }

    public function updated(HealthTarget $healthTarget): void
    {
        if ($healthTarget->wasChanged('status')) {
            $this->sendStatusNotification($healthTarget);
        }
    }

    private function sendStatusNotification(HealthTarget $healthTarget): void
    {
        $notification = match ($healthTarget->status) {
            'achieved', 'completed' => $this->completionNotification($healthTarget),
            'failed' => ['Target period ended', "The target period for '{$healthTarget->target_title}' has ended.", 'target_missed'],
            'cancelled' => ['Daily goal cancelled', "Your goal '{$healthTarget->target_title}' was cancelled.", 'target_cancelled'],
            default => null,
        };

        if ($notification) {
            $healthTarget->patient?->notify(new DashboardNotification(...$notification));
        }
    }

    private function completionNotification(HealthTarget $healthTarget): array
    {
        return match ($healthTarget->target_category ?? $healthTarget->target_type) {
            'steps' => [
                'Step Goal Achieved',
                'Congratulations! You completed your daily walking goal.',
                'target_achieved',
            ],
            'hydration' => [
                'Daily Hydration Goal Completed',
                'Congratulations! You have reached your '.$this->litres((float) $healthTarget->target_value).' hydration target today.',
                'target_achieved',
            ],
            'sleep' => [
                'Sleep Goal Completed',
                'Congratulations! You reached your '.$healthTarget->target_value.'-hour sleep goal today.',
                'target_achieved',
            ],
            default => ['Daily Goal Completed', 'Congratulations! You completed your daily wellness goal.', 'target_achieved'],
        };
    }

    private function litres(float $millilitres): string
    {
        return rtrim(rtrim(number_format($millilitres / 1000, 2), '0'), '.').'L';
    }
}
