<?php

namespace App\Observers;

use App\Models\UserPackage;
use App\Notifications\DashboardNotification;

class UserPackageObserver
{
    public function created(UserPackage $userPackage): void
    {
        $userPackage->loadMissing(['patient', 'healthcarePackage']);

        if (! $userPackage->patient || ! $userPackage->healthcarePackage) {
            return;
        }

        $userPackage->patient->notify(new DashboardNotification(
            'Package registration confirmed',
            "You are now registered for the {$userPackage->healthcarePackage->package_name}.",
            'package_confirmation',
        ));
    }
}
