<?php

namespace App\Observers;

use App\Models\HealthcarePackage;
use App\Models\User;
use App\Notifications\DashboardNotification;
use Illuminate\Support\Facades\Notification;

class HealthcarePackageObserver
{
    public function updated(HealthcarePackage $healthcarePackage): void
    {
        if (! $healthcarePackage->wasChanged([
            'package_name',
            'description',
            'price',
            'duration',
            'status',
        ])) {
            return;
        }

        $message = $healthcarePackage->wasChanged('status') && in_array($healthcarePackage->status, ['cancelled', 'inactive'], true)
            ? "The {$healthcarePackage->package_name} is currently unavailable. Your existing registration remains recorded."
            : "The {$healthcarePackage->package_name} details have been updated. Please review the latest information.";

        User::query()
            ->whereHas('packageRegistrations', function ($query) use ($healthcarePackage) {
                $query->where('package_id', $healthcarePackage->package_id)
                    ->where('status', 'active');
            })
            ->chunkById(100, function ($patients) use ($message) {
                Notification::send($patients, new DashboardNotification(
                    'Healthcare package updated',
                    $message,
                    'package_update',
                ));
            });
    }
}
